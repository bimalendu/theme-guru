/**
 * A grid of big, clickable choice cards (works like radio buttons).
 */
import { useRef } from '@wordpress/element';

export default function OptionGrid( {
	label,
	value,
	onChange,
	options,
	columns = 2,
	className = '',
} ) {
	const refs = useRef( [] );

	const onKeyDown = ( event, index ) => {
		const keys = {
			ArrowRight: 1,
			ArrowDown: 1,
			ArrowLeft: -1,
			ArrowUp: -1,
		};
		if ( ! keys[ event.key ] ) {
			return;
		}
		event.preventDefault();
		const next =
			( index + keys[ event.key ] + options.length ) % options.length;
		refs.current[ next ]?.focus();
		onChange( options[ next ].value );
	};

	const selectedIndex = Math.max(
		0,
		options.findIndex( ( o ) => o.value === value )
	);

	return (
		<div
			className={ `tg-option-grid tg-cols-${ columns } ${ className }` }
			role="radiogroup"
			aria-label={ label }
		>
			{ options.map( ( option, index ) => {
				const selected = option.value === value;
				return (
					<button
						key={ option.value }
						ref={ ( el ) => ( refs.current[ index ] = el ) }
						type="button"
						role="radio"
						aria-checked={ selected }
						tabIndex={ index === selectedIndex ? 0 : -1 }
						className={ `tg-option${ selected ? ' is-selected' : '' }` }
						onClick={ () => onChange( option.value ) }
						onKeyDown={ ( e ) => onKeyDown( e, index ) }
					>
						{ option.preview && (
							<span className="tg-option__preview">
								{ option.preview }
							</span>
						) }
						<span className="tg-option__label">
							{ option.label }
						</span>
						{ option.description && (
							<span className="tg-option__description">
								{ option.description }
							</span>
						) }
						{ selected && (
							<span
								className="tg-option__check"
								aria-hidden="true"
							>
								✓
							</span>
						) }
					</button>
				);
			} ) }
		</div>
	);
}
