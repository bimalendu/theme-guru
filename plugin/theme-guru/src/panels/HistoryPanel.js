import { useState } from '@wordpress/element';
import { Button, TextControl } from '@wordpress/components';
import { dateI18n, getSettings } from '@wordpress/date';
import { __, sprintf } from '@wordpress/i18n';
import Section, { StepIntro } from '../components/Section';
import ConfirmModal from '../components/ConfirmModal';
import { api, errorMessage } from '../api';
import { derivePalette } from '../utils/color';

export default function HistoryPanel( {
	state,
	setState,
	notify,
	onResetOverride,
	isDirty,
} ) {
	const [ label, setLabel ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ confirm, setConfirm ] = useState( null );
	const format = `${ getSettings().formats.date } ${ getSettings().formats.time }`;

	const run = async ( fn, message ) => {
		setBusy( true );
		try {
			setState( await fn() );
			if ( message ) {
				notify( message );
			}
		} catch ( e ) {
			notify( errorMessage( e ), 'error' );
		}
		setBusy( false );
		setConfirm( null );
	};

	const overrides = Object.entries( state.overrides ).filter(
		( [ , on ] ) => on
	);

	return (
		<div className="tg-step">
			<StepIntro title={ __( 'History and undo', 'theme-guru' ) }>
				{ __(
					'Every time you publish, restore or reset, a backup of the design is saved here first. Restoring a backup is instant and can itself be undone.',
					'theme-guru'
				) }
			</StepIntro>

			<Section
				title={ __( 'Save a backup now', 'theme-guru' ) }
				help={ __(
					'Handy before trying something new.',
					'theme-guru'
				) }
			>
				<div className="tg-row">
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Name (optional)', 'theme-guru' ) }
						hideLabelFromVision
						placeholder={ __( 'e.g. Summer look', 'theme-guru' ) }
						value={ label }
						onChange={ setLabel }
					/>
					<Button
						variant="secondary"
						disabled={ busy }
						onClick={ () =>
							run(
								() => api.createSnapshot( label ),
								__( 'Backup saved.', 'theme-guru' )
							).then( () => setLabel( '' ) )
						}
					>
						{ __( 'Save backup', 'theme-guru' ) }
					</Button>
				</div>
			</Section>

			<Section title={ __( 'Saved backups', 'theme-guru' ) }>
				{ ! state.snapshots.length && (
					<p className="tg-muted">
						{ __(
							'No backups yet. One is made automatically the first time you publish.',
							'theme-guru'
						) }
					</p>
				) }
				<ul className="tg-snapshots">
					{ state.snapshots.map( ( snap ) => {
						const palette = derivePalette( snap.settings.colors );
						return (
							<li key={ snap.id } className="tg-snapshot">
								<span
									className="tg-swatches"
									aria-hidden="true"
								>
									{ [
										'background',
										'foreground',
										'primary',
										'accent',
									].map( ( k ) => (
										<span
											key={ k }
											style={ {
												background: palette[ k ],
											} }
										/>
									) ) }
								</span>
								<span className="tg-snapshot__text">
									<strong>{ snap.label }</strong>
									<span className="tg-muted">
										{ dateI18n( format, snap.date ) }
										{ snap.kind === 'manual'
											? ` · ${ __( 'saved by you', 'theme-guru' ) }`
											: '' }
									</span>
								</span>
								<Button
									variant="secondary"
									size="compact"
									disabled={ busy }
									onClick={ () =>
										setConfirm( { type: 'restore', snap } )
									}
								>
									{ __( 'Restore', 'theme-guru' ) }
								</Button>
								<Button
									variant="tertiary"
									size="compact"
									isDestructive
									disabled={ busy }
									label={ __(
										'Delete this backup',
										'theme-guru'
									) }
									onClick={ () =>
										run( () =>
											api.deleteSnapshot( snap.id )
										)
									}
								>
									{ __( 'Delete', 'theme-guru' ) }
								</Button>
							</li>
						);
					} ) }
				</ul>
			</Section>

			{ overrides.length > 0 && (
				<Section
					title={ __(
						'Changes made in the Site Editor',
						'theme-guru'
					) }
					help={ __(
						'These Site Editor changes take priority over Theme Guru. Undo them to use the design from this page again.',
						'theme-guru'
					) }
				>
					<div className="tg-row">
						{ overrides.map( ( [ key ] ) => (
							<Button
								key={ key }
								variant="secondary"
								onClick={ () => onResetOverride( key ) }
							>
								{
									{
										header: __(
											'Undo header edits',
											'theme-guru'
										),
										footer: __(
											'Undo footer edits',
											'theme-guru'
										),
										styles: __(
											'Undo Styles panel edits',
											'theme-guru'
										),
									}[ key ]
								}
							</Button>
						) ) }
					</div>
				</Section>
			) }

			<Section title={ __( 'Start over', 'theme-guru' ) }>
				<div className="tg-row">
					<Button
						variant="secondary"
						isDestructive
						disabled={ busy }
						onClick={ () => setConfirm( { type: 'reset' } ) }
					>
						{ __( 'Reset design to default', 'theme-guru' ) }
					</Button>
					{ state.has_starter_pages && (
						<Button
							variant="tertiary"
							isDestructive
							disabled={ busy }
							onClick={ () => setConfirm( { type: 'starter' } ) }
						>
							{ __( 'Remove sample pages', 'theme-guru' ) }
						</Button>
					) }
				</div>
			</Section>

			{ confirm?.type === 'restore' && (
				<ConfirmModal
					title={ __( 'Restore this backup?', 'theme-guru' ) }
					confirmLabel={ __( 'Restore', 'theme-guru' ) }
					isBusy={ busy }
					onCancel={ () => setConfirm( null ) }
					onConfirm={ () =>
						run(
							() => api.restoreSnapshot( confirm.snap.id ),
							sprintf(
								/* translators: %s: backup name */
								__(
									'Restored “%s”. Your site now uses that design.',
									'theme-guru'
								),
								confirm.snap.label
							)
						)
					}
				>
					<p>
						{ __(
							'Your site will switch to this design straight away. Your current design is backed up first, so you can switch back.',
							'theme-guru'
						) }
					</p>
					{ isDirty && (
						<p>
							<strong>
								{ __(
									'Unpublished changes you’ve made on this screen will be lost.',
									'theme-guru'
								) }
							</strong>
						</p>
					) }
				</ConfirmModal>
			) }
			{ confirm?.type === 'reset' && (
				<ConfirmModal
					title={ __( 'Reset to the default design?', 'theme-guru' ) }
					confirmLabel={ __( 'Reset design', 'theme-guru' ) }
					isDestructive
					isBusy={ busy }
					onCancel={ () => setConfirm( null ) }
					onConfirm={ () =>
						run(
							api.reset,
							__(
								'Design reset. Your previous design was backed up.',
								'theme-guru'
							)
						)
					}
				>
					<p>
						{ __(
							'Colours, fonts, header and footer go back to how they were when you installed Theme Guru. Your pages, posts and pictures are not touched. A backup is saved first.',
							'theme-guru'
						) }
					</p>
				</ConfirmModal>
			) }
			{ confirm?.type === 'starter' && (
				<ConfirmModal
					title={ __( 'Remove the sample pages?', 'theme-guru' ) }
					confirmLabel={ __( 'Move to trash', 'theme-guru' ) }
					isDestructive
					isBusy={ busy }
					onCancel={ () => setConfirm( null ) }
					onConfirm={ () =>
						run(
							api.removeStarterContent,
							__(
								'Sample pages moved to the trash. You can restore them from Pages → Trash for 30 days.',
								'theme-guru'
							)
						)
					}
				>
					<p>
						{ __(
							'All pages and menus added by a starter site go to the trash, including any edits you made to them. You can restore them from Pages → Trash for 30 days.',
							'theme-guru'
						) }
					</p>
				</ConfirmModal>
			) }
		</div>
	);
}
