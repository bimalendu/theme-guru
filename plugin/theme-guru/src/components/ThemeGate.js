/**
 * Shown when the Guru Base theme isn't active yet: one button to fix it.
 */
import { useState } from '@wordpress/element';
import { Button, Notice } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { api, errorMessage } from '../api';

export default function ThemeGate( { state, setState } ) {
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const { theme } = state;
	const { urls, nonces } = window.themeGuru;

	const activate = async () => {
		setBusy( true );
		setError( '' );
		try {
			setState( await api.activateTheme() );
		} catch ( e ) {
			setError( errorMessage( e ) );
		}
		setBusy( false );
	};

	const canDoIt =
		theme.can_activate && ( theme.installed || theme.can_install );

	return (
		<div className="tg-gate">
			<div className="tg-gate__card">
				<span
					className="tg-gate__icon dashicons dashicons-art"
					aria-hidden="true"
				/>
				<h2>{ __( 'Welcome to Theme Guru', 'theme-guru' ) }</h2>
				<p>
					{ sprintf(
						/* translators: %s: current theme name */
						__(
							'Theme Guru designs your site using its own flexible theme, “Guru Base”. Your site currently uses “%s”.',
							'theme-guru'
						),
						theme.active_name
					) }
				</p>
				<p>
					{ __(
						'Switching is safe: your pages, posts, pictures and menus all stay exactly where they are. You can switch back any time under Appearance → Themes.',
						'theme-guru'
					) }
				</p>
				{ error && (
					<Notice
						status="error"
						isDismissible={ false }
						className="tg-notice"
					>
						{ error }
					</Notice>
				) }
				{ canDoIt ? (
					<Button
						variant="primary"
						className="tg-big-button"
						onClick={ activate }
						isBusy={ busy }
						disabled={ busy }
					>
						{ theme.installed
							? __(
									'Switch to Guru Base and start',
									'theme-guru'
								)
							: __(
									'Install Guru Base and start',
									'theme-guru'
								) }
					</Button>
				) : (
					<Notice
						status="warning"
						isDismissible={ false }
						className="tg-notice"
					>
						{ __(
							'Your account isn’t allowed to change the theme. Please ask the site’s administrator to switch to Guru Base.',
							'theme-guru'
						) }
					</Notice>
				) }
				{ error && theme.bundled && (
					<p>
						<Button
							variant="link"
							href={ `${ urls.adminPost }?action=theme_guru_download_base&_wpnonce=${ nonces.downloadBase }` }
						>
							{ __(
								'Download the Guru Base theme to upload it yourself',
								'theme-guru'
							) }
						</Button>
					</p>
				) }
			</div>
		</div>
	);
}
