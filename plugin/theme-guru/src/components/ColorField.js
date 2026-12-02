/**
 * Colour chooser: a swatch that opens a picker, plus a hex box for people who
 * have brand colours to paste in.
 */
import { Dropdown, ColorPicker, Button } from '@wordpress/components';
import { useState, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useInstanceId } from '@wordpress/compose';
import { normalize } from '../utils/color';

export default function ColorField( { label, help, value, onChange } ) {
	const id = useInstanceId( ColorField, 'tg-color' );
	const [ text, setText ] = useState( value );
	useEffect( () => setText( value ), [ value ] );

	return (
		<div className="tg-color-field">
			<Dropdown
				popoverProps={ { placement: 'bottom-start' } }
				renderToggle={ ( { isOpen, onToggle } ) => (
					<Button
						className="tg-color-field__swatch"
						onClick={ onToggle }
						aria-expanded={ isOpen }
						aria-label={ `${ label }: ${ value }. ${ __( 'Click to change', 'theme-guru' ) }` }
						style={ { background: value } }
					/>
				) }
				renderContent={ () => (
					<ColorPicker
						color={ value }
						enableAlpha={ false }
						onChange={ ( hex ) => {
							const clean = normalize( hex );
							if ( clean ) {
								onChange( clean );
							}
						} }
					/>
				) }
			/>
			<div className="tg-color-field__text">
				<label className="tg-color-field__label" htmlFor={ id }>
					{ label }
				</label>
				{ help && (
					<span className="tg-color-field__help">{ help }</span>
				) }
			</div>
			<input
				id={ id }
				className="tg-color-field__hex"
				value={ text }
				maxLength={ 7 }
				spellCheck={ false }
				onChange={ ( e ) => {
					setText( e.target.value );
					const clean = normalize( e.target.value );
					if ( clean ) {
						onChange( clean );
					}
				} }
				onBlur={ () => setText( value ) }
			/>
		</div>
	);
}
