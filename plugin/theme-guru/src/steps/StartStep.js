import { useState } from '@wordpress/element';
import { Button, CheckboxControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { StepIntro } from '../components/Section';
import ConfirmModal from '../components/ConfirmModal';
import { api, errorMessage } from '../api';
import { applyStarterDesign } from '../utils/settings';

function Swatches( { palette } ) {
	return (
		<span className="tg-swatches" aria-hidden="true">
			{ [ 'background', 'foreground', 'primary', 'accent' ].map(
				( slug ) => (
					<span
						key={ slug }
						style={ { background: palette[ slug ] } }
					/>
				)
			) }
		</span>
	);
}

export default function StartStep( {
	state,
	draft,
	setDraft,
	setState,
	notify,
	onNext,
	isWizard,
} ) {
	const [ confirming, setConfirming ] = useState( null );
	const [ useLook, setUseLook ] = useState( true );
	const [ busy, setBusy ] = useState( false );
	const fonts = window.themeGuru.presets.fonts;
	const pairings = window.themeGuru.presets.pairings;

	const pairingFor = ( starter ) =>
		pairings.find( ( p ) => p.id === starter.settings.fonts.pairing );

	const importStarter = async () => {
		setBusy( true );
		try {
			const result = await api.importStarter( confirming.id );
			setState( result );
			if ( useLook ) {
				setDraft(
					applyStarterDesign( draft, result.import.settings, true )
				);
			}
			const created = result.import.created.length;
			notify(
				created
					? sprintf(
							/* translators: %d: number of pages */
							__(
								'Done! %d sample pages were added. Replace the sample text with your own whenever you like.',
								'theme-guru'
							),
							created
						)
					: __(
							'Those pages already exist, so nothing was changed. Your menu was updated.',
							'theme-guru'
						)
			);
			setConfirming( null );
			if ( isWizard ) {
				onNext();
			}
		} catch ( e ) {
			notify( errorMessage( e ), 'error' );
		}
		setBusy( false );
	};

	const lookOnly = ( starter ) => {
		setDraft( applyStarterDesign( draft, starter.settings ) );
		notify(
			sprintf(
				/* translators: %s: starter name */
				__(
					'Using the %s look. It is only a preview until you publish.',
					'theme-guru'
				),
				starter.name
			)
		);
		if ( isWizard ) {
			onNext();
		}
	};

	return (
		<div className="tg-step">
			<StepIntro
				title={
					isWizard
						? __( 'Let’s design your website', 'theme-guru' )
						: __( 'Starter sites', 'theme-guru' )
				}
			>
				{ __(
					'Pick the starting point closest to your kind of site. You can change every colour, font and layout afterwards, so there is no wrong choice.',
					'theme-guru'
				) }
			</StepIntro>

			<div className="tg-starters">
				{ state.starters.map( ( starter ) => {
					const pairing = pairingFor( starter );
					return (
						<div key={ starter.id } className="tg-starter">
							<div
								className="tg-starter__sample"
								style={ {
									background: starter.palette.background,
									color: starter.palette.foreground,
								} }
							>
								<span
									className="tg-starter__sample-heading"
									style={ {
										fontFamily:
											fonts[ pairing?.heading ]
												?.fontFamily,
									} }
								>
									{ starter.name }
								</span>
								<span
									className="tg-starter__sample-button"
									style={ {
										background: starter.palette.primary,
										color: starter.palette[ 'on-primary' ],
										borderRadius:
											starter.settings.layout.buttons ===
											'pill'
												? 999
												: 6,
									} }
								>
									{ __( 'Button', 'theme-guru' ) }
								</span>
								<Swatches palette={ starter.palette } />
							</div>
							<div className="tg-starter__body">
								<h3>{ starter.name }</h3>
								<p>{ starter.description }</p>
								<p className="tg-starter__pages">
									<strong>
										{ __( 'Pages:', 'theme-guru' ) }
									</strong>{ ' ' }
									{ starter.pages.join( ', ' ) }
								</p>
								<div className="tg-starter__actions">
									<Button
										variant="primary"
										onClick={ () =>
											setConfirming( starter )
										}
										disabled={ ! state.theme.active }
									>
										{ __(
											'Use this starter',
											'theme-guru'
										) }
									</Button>
									<Button
										variant="secondary"
										onClick={ () => lookOnly( starter ) }
									>
										{ __( 'Just the look', 'theme-guru' ) }
									</Button>
								</div>
							</div>
						</div>
					);
				} ) }
			</div>

			{ isWizard && (
				<p className="tg-skip">
					<Button variant="link" onClick={ onNext }>
						{ __(
							'Skip: I’ll keep my current pages and choose colours myself',
							'theme-guru'
						) }
					</Button>
				</p>
			) }

			{ confirming && (
				<ConfirmModal
					title={ sprintf(
						/* translators: %s: starter name */
						__( 'Use the %s starter?', 'theme-guru' ),
						confirming.name
					) }
					confirmLabel={ __( 'Yes, add the pages', 'theme-guru' ) }
					onConfirm={ importStarter }
					onCancel={ () => setConfirming( null ) }
					isBusy={ busy }
				>
					<p>
						{ __(
							'These pages will be added, filled with sample text and pictures you can replace:',
							'theme-guru'
						) }
					</p>
					<ul className="tg-list">
						{ confirming.pages.map( ( title ) => (
							<li key={ title }>{ title }</li>
						) ) }
					</ul>
					<p>
						{ __(
							'Your existing pages and posts are never changed or deleted. If a page with the same name already exists, it is left alone. A menu will be created, and the new Home page becomes your front page (if this starter has one).',
							'theme-guru'
						) }
					</p>
					<CheckboxControl
						__nextHasNoMarginBottom
						label={ __(
							'Also use this starter’s colours, fonts and layout',
							'theme-guru'
						) }
						checked={ useLook }
						onChange={ setUseLook }
					/>
				</ConfirmModal>
			) }
		</div>
	);
}
