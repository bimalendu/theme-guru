import { useState } from '@wordpress/element';
import {
	Button,
	FormFileUpload,
	Notice,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Section, { StepIntro } from '../components/Section';
import ConfirmModal from '../components/ConfirmModal';
import { api, errorMessage } from '../api';

function download( filename, text ) {
	const blob = new window.Blob( [ text ], { type: 'application/json' } );
	const url = window.URL.createObjectURL( blob );
	const a = document.createElement( 'a' );
	a.href = url;
	a.download = filename;
	document.body.appendChild( a );
	a.click();
	a.remove();
	window.URL.revokeObjectURL( url );
}

export default function TransferPanel( { state, setState, notify, isDirty } ) {
	const { urls, nonces, zipReady } = window.themeGuru;
	const [ themeName, setThemeName ] = useState(
		state.site.title ? `${ state.site.title } Theme` : ''
	);
	const [ pending, setPending ] = useState( null );
	const [ busy, setBusy ] = useState( false );

	const exportSettings = async () => {
		try {
			const data = await api.exportSettings();
			const slug = ( state.site.title || 'my-site' )
				.toLowerCase()
				.replace( /[^a-z0-9]+/g, '-' )
				.replace( /^-|-$/g, '' );
			download(
				`${ slug }-design.json`,
				JSON.stringify( data, null, 2 )
			);
		} catch ( e ) {
			notify( errorMessage( e ), 'error' );
		}
	};

	const readFile = ( event ) => {
		const file = event.target.files?.[ 0 ];
		event.target.value = '';
		if ( ! file ) {
			return;
		}
		if ( file.size > 100 * 1024 ) {
			notify(
				__(
					'That file is too big to be a Theme Guru design file.',
					'theme-guru'
				),
				'error'
			);
			return;
		}
		const reader = new window.FileReader();
		reader.onload = () =>
			setPending( { name: file.name, text: String( reader.result ) } );
		reader.readAsText( file );
	};

	const importSettings = async () => {
		setBusy( true );
		try {
			setState( await api.importSettings( pending.text ) );
			notify(
				__(
					'Design imported and published. Your previous design was backed up in History.',
					'theme-guru'
				)
			);
		} catch ( e ) {
			notify( errorMessage( e ), 'error' );
		}
		setBusy( false );
		setPending( null );
	};

	return (
		<div className="tg-step">
			<StepIntro title={ __( 'Export and import', 'theme-guru' ) }>
				{ __(
					'Copy your design to another website, keep a copy safe, or turn it into a theme of its own.',
					'theme-guru'
				) }
			</StepIntro>

			<Section
				title={ __( 'Design file', 'theme-guru' ) }
				help={ __(
					'A small file with your colours, fonts, layout and details. Import it on any site that has Theme Guru.',
					'theme-guru'
				) }
			>
				<div className="tg-row">
					<Button variant="secondary" onClick={ exportSettings }>
						{ __( 'Download design file', 'theme-guru' ) }
					</Button>
					<FormFileUpload
						accept="application/json,.json"
						onChange={ readFile }
						render={ ( { openFileDialog } ) => (
							<Button
								variant="secondary"
								onClick={ openFileDialog }
							>
								{ __( 'Import a design file…', 'theme-guru' ) }
							</Button>
						) }
					/>
				</div>
			</Section>

			<Section
				title={ __( 'Download as a theme', 'theme-guru' ) }
				help={ __(
					'Creates a complete theme (.zip) with your design built in. It works on any WordPress 7.0+ site, even without Theme Guru. Install it under Appearance → Themes → Add New → Upload Theme.',
					'theme-guru'
				) }
			>
				{ ! zipReady && (
					<Notice
						status="warning"
						isDismissible={ false }
						className="tg-notice"
					>
						{ __(
							'Your web host is missing the PHP “Zip” feature, so themes cannot be packaged. Ask your host to enable it.',
							'theme-guru'
						) }
					</Notice>
				) }
				{ isDirty && (
					<Notice
						status="info"
						isDismissible={ false }
						className="tg-notice"
					>
						{ __(
							'Only published changes are included. Publish first to include your latest edits.',
							'theme-guru'
						) }
					</Notice>
				) }
				<form
					method="post"
					action={ urls.adminPost }
					className="tg-row"
				>
					<input
						type="hidden"
						name="action"
						value="theme_guru_export_theme"
					/>
					<input
						type="hidden"
						name="_wpnonce"
						value={ nonces.exportTheme }
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						name="theme_name"
						label={ __( 'Theme name', 'theme-guru' ) }
						value={ themeName }
						onChange={ setThemeName }
					/>
					<Button
						variant="primary"
						type="submit"
						disabled={ ! zipReady || ! themeName.trim() }
					>
						{ __( 'Download theme (.zip)', 'theme-guru' ) }
					</Button>
				</form>
			</Section>

			{ pending && (
				<ConfirmModal
					title={ __( 'Import this design?', 'theme-guru' ) }
					confirmLabel={ __( 'Import and publish', 'theme-guru' ) }
					onConfirm={ importSettings }
					onCancel={ () => setPending( null ) }
					isBusy={ busy }
				>
					<p>
						<strong>{ pending.name }</strong>
					</p>
					<p>
						{ __(
							'Your site will switch to the imported design straight away. Your current design is backed up first, so you can undo this from History.',
							'theme-guru'
						) }
					</p>
				</ConfirmModal>
			) }
		</div>
	);
}
