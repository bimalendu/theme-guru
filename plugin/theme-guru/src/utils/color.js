import { __ } from '@wordpress/i18n';

/**
 * Colour helpers. Mirrors includes/class-color.php so the instant preview
 * matches what the server renders.
 */

export function normalize( value ) {
	if ( typeof value !== 'string' ) {
		return null;
	}
	let v = value.trim().toLowerCase();
	const short = /^#([0-9a-f])([0-9a-f])([0-9a-f])$/.exec( v );
	if ( short ) {
		v = `#${ short[ 1 ] }${ short[ 1 ] }${ short[ 2 ] }${ short[ 2 ] }${ short[ 3 ] }${ short[ 3 ] }`;
	}
	return /^#[0-9a-f]{6}$/.test( v ) ? v : null;
}

export function toRgb( hex ) {
	const v = normalize( hex ) || '#000000';
	return [ 1, 3, 5 ].map( ( i ) => parseInt( v.slice( i, i + 2 ), 16 ) );
}

export function toHex( [ r, g, b ] ) {
	return (
		'#' +
		[ r, g, b ]
			.map( ( c ) =>
				Math.max( 0, Math.min( 255, Math.round( c ) ) )
					.toString( 16 )
					.padStart( 2, '0' )
			)
			.join( '' )
	);
}

export function mix( a, b, amount ) {
	const ca = toRgb( a );
	const cb = toRgb( b );
	return toHex( ca.map( ( c, i ) => c + ( cb[ i ] - c ) * amount ) );
}

export function luminance( hex ) {
	const weights = [ 0.2126, 0.7152, 0.0722 ];
	return toRgb( hex ).reduce( ( sum, channel, i ) => {
		const c = channel / 255;
		const lin =
			c <= 0.03928 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
		return sum + weights[ i ] * lin;
	}, 0 );
}

export function contrast( a, b ) {
	const la = luminance( a );
	const lb = luminance( b );
	return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
}

export function readableOn( background ) {
	return contrast( background, '#ffffff' ) >=
		contrast( background, '#111111' )
		? '#ffffff'
		: '#111111';
}

export function derivePalette( colors ) {
	const { background: bg, foreground: fg, primary, accent } = colors;
	return {
		background: bg,
		foreground: fg,
		primary,
		'on-primary': readableOn( primary ),
		accent,
		surface: mix( bg, fg, 0.05 ),
		border: mix( bg, fg, 0.15 ),
		muted: mix( fg, bg, 0.35 ),
	};
}

/**
 * Plain-language readability problems with a colour set.
 *
 * @param {Object} colors background, foreground, primary, accent.
 * @return {Array<{level: string, message: string}>} Problems found.
 */
export function readabilityIssues( colors ) {
	const issues = [];
	const palette = derivePalette( colors );
	if ( contrast( colors.foreground, colors.background ) < 4.5 ) {
		issues.push( {
			level: 'error',
			message: __(
				'Your text colour is hard to read on your background colour. Try making one much lighter or darker.',
				'theme-guru'
			),
		} );
	}
	if ( contrast( colors.primary, colors.background ) < 3 ) {
		issues.push( {
			level: 'warning',
			message: __(
				'Links and buttons in your main colour may be hard to spot on the background.',
				'theme-guru'
			),
		} );
	}
	if ( contrast( palette[ 'on-primary' ], colors.primary ) < 4.5 ) {
		issues.push( {
			level: 'warning',
			message: __(
				'Button text may be hard to read on your main colour. A darker or brighter main colour will help.',
				'theme-guru'
			),
		} );
	}
	return issues;
}
