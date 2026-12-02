/**
 * Explains, in plain words, when a Site Editor change is hiding Theme Guru's
 * design, and offers to undo it.
 */
import { Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const MESSAGES = {
	header: () =>
		__(
			'Your header was edited in the Site Editor, so header changes made here won’t show.',
			'theme-guru'
		),
	footer: () =>
		__(
			'Your footer was edited in the Site Editor, so footer changes made here won’t show.',
			'theme-guru'
		),
	styles: () =>
		__(
			'Some colours, fonts or sizes were changed in the Site Editor’s Styles panel. Those changes take priority over the choices made here.',
			'theme-guru'
		),
};

export default function OverrideNotice( { target, overrides, onReset } ) {
	if ( ! overrides?.[ target ] ) {
		return null;
	}
	return (
		<Notice
			status="warning"
			isDismissible={ false }
			className="tg-notice"
			actions={ [
				{
					label: __( 'Use Theme Guru’s design again', 'theme-guru' ),
					onClick: () => onReset( target ),
					variant: 'secondary',
				},
			] }
		>
			{ MESSAGES[ target ]() }{ ' ' }
			{ __(
				'A backup is saved first, so you can undo this from History.',
				'theme-guru'
			) }
		</Notice>
	);
}
