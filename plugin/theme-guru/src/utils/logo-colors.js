/**
 * Pick brand colours from a logo image, entirely in the browser.
 */
import { contrast, mix, toHex } from './color';

function saturation( [ r, g, b ] ) {
	const max = Math.max( r, g, b );
	const min = Math.min( r, g, b );
	return max === 0 ? 0 : ( max - min ) / max;
}

function loadImage( url ) {
	return new Promise( ( resolve, reject ) => {
		const img = new window.Image();
		img.crossOrigin = 'anonymous';
		img.onload = () => resolve( img );
		img.onerror = reject;
		img.src = url;
	} );
}

/**
 * @param {string} url Image URL (same site).
 * @return {Promise<Object|null>} { background, foreground, primary, accent } or null.
 */
export async function coloursFromLogo( url ) {
	const img = await loadImage( url );
	const size = 64;
	const canvas = document.createElement( 'canvas' );
	canvas.width = size;
	canvas.height = size;
	const ctx = canvas.getContext( '2d' );
	ctx.drawImage( img, 0, 0, size, size );
	const { data } = ctx.getImageData( 0, 0, size, size );

	// Bucket colours (5 bits per channel), skipping transparent / near-white / near-black.
	const buckets = new Map();
	for ( let i = 0; i < data.length; i += 4 ) {
		if ( data[ i + 3 ] < 128 ) {
			continue;
		}
		const rgb = [ data[ i ], data[ i + 1 ], data[ i + 2 ] ];
		const max = Math.max( ...rgb );
		const min = Math.min( ...rgb );
		if ( min > 235 || max < 25 ) {
			continue;
		}
		const key = rgb.map( ( c ) => Math.floor( c / 8 ) ).join( ',' );
		const entry = buckets.get( key ) || { count: 0, sum: [ 0, 0, 0 ] };
		entry.count++;
		rgb.forEach( ( c, j ) => ( entry.sum[ j ] += c ) );
		buckets.set( key, entry );
	}
	const ranked = [ ...buckets.values() ]
		.map( ( e ) => {
			const rgb = e.sum.map( ( s ) => s / e.count );
			return { rgb, score: e.count * ( 0.3 + saturation( rgb ) ) };
		} )
		.sort( ( a, b ) => b.score - a.score );

	if ( ! ranked.length ) {
		return null;
	}
	let primary = toHex( ranked[ 0 ].rgb );
	// Pick an accent that is noticeably different from the primary.
	const accentEntry = ranked.find(
		( c ) => contrast( toHex( c.rgb ), primary ) > 1.6
	);
	const accent = accentEntry
		? toHex( accentEntry.rgb )
		: mix( primary, '#ffffff', 0.35 );

	// Make sure the main colour is readable on white (darken if needed).
	let guard = 0;
	while ( contrast( primary, '#ffffff' ) < 3 && guard++ < 10 ) {
		primary = mix( primary, '#000000', 0.12 );
	}
	return {
		background: '#ffffff',
		foreground: mix( primary, '#000000', 0.82 ),
		primary,
		accent,
	};
}
