import { Modal, Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

export default function ConfirmModal( {
	title,
	children,
	confirmLabel,
	onConfirm,
	onCancel,
	isDestructive = false,
	isBusy = false,
} ) {
	return (
		<Modal
			title={ title }
			onRequestClose={ onCancel }
			className="tg-modal"
			size="medium"
		>
			<div className="tg-modal__body">{ children }</div>
			<div className="tg-modal__actions">
				<Button
					variant="tertiary"
					onClick={ onCancel }
					disabled={ isBusy }
				>
					{ __( 'Cancel', 'theme-guru' ) }
				</Button>
				<Button
					variant="primary"
					isDestructive={ isDestructive }
					onClick={ onConfirm }
					isBusy={ isBusy }
					disabled={ isBusy }
				>
					{ confirmLabel }
				</Button>
			</div>
		</Modal>
	);
}
