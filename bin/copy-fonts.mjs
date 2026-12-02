#!/usr/bin/env node
/**
 * Copies self-hosted variable fonts (latin + latin-ext only) from @fontsource-variable
 * packages into the Guru Base theme, and writes the font catalogue the plugin uses.
 *
 * Run with: npm run fonts
 */
import { readFileSync, writeFileSync, mkdirSync, copyFileSync, existsSync, rmSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const themeFonts = join( root, 'theme/guru-base/assets/fonts' );
const catalogue = join( root, 'plugin/theme-guru/presets/fonts.json' );

// slug => [ package, display name, CSS fallback stack ]
const FONTS = {
	inter: [ 'inter', 'Inter', 'sans-serif' ],
	'playfair-display': [ 'playfair-display', 'Playfair Display', 'Georgia, serif' ],
	'source-sans-3': [ 'source-sans-3', 'Source Sans 3', 'sans-serif' ],
	nunito: [ 'nunito', 'Nunito', 'sans-serif' ],
	fraunces: [ 'fraunces', 'Fraunces', 'Georgia, serif' ],
	lora: [ 'lora', 'Lora', 'Georgia, serif' ],
	'cormorant-garamond': [ 'cormorant-garamond', 'Cormorant Garamond', 'Georgia, serif' ],
	montserrat: [ 'montserrat', 'Montserrat', 'sans-serif' ],
	'space-grotesk': [ 'space-grotesk', 'Space Grotesk', 'sans-serif' ],
	manrope: [ 'manrope', 'Manrope', 'sans-serif' ],
	outfit: [ 'outfit', 'Outfit', 'sans-serif' ],
	'dm-sans': [ 'dm-sans', 'DM Sans', 'sans-serif' ],
	merriweather: [ 'merriweather', 'Merriweather', 'Georgia, serif' ],
	'open-sans': [ 'open-sans', 'Open Sans', 'sans-serif' ],
};

const SUBSETS = [ 'latin', 'latin-ext' ];
const out = {};

rmSync( themeFonts, { recursive: true, force: true } );

for ( const [ slug, [ pkg, name, fallback ] ] of Object.entries( FONTS ) ) {
	const pkgDir = join( root, 'node_modules/@fontsource-variable', pkg );
	const destDir = join( themeFonts, slug );
	mkdirSync( destDir, { recursive: true } );
	const faces = [];

	for ( const cssFile of [ 'wght.css', 'wght-italic.css' ] ) {
		const cssPath = join( pkgDir, cssFile );
		if ( ! existsSync( cssPath ) ) {
			continue;
		}
		const css = readFileSync( cssPath, 'utf8' );
		const blocks = css.split( '@font-face' ).slice( 1 );
		for ( const block of blocks ) {
			const file = /url\(\.\/files\/([^)]+)\)/.exec( block )?.[ 1 ];
			const style = /font-style:\s*(\w+)/.exec( block )?.[ 1 ];
			const weight = /font-weight:\s*([\d ]+);/.exec( block )?.[ 1 ];
			const range = /unicode-range:\s*([^;]+);/.exec( block )?.[ 1 ];
			const subset = SUBSETS.find( ( s ) => file?.startsWith( `${ pkg }-${ s }-wght` ) );
			if ( ! file || ! subset ) {
				continue;
			}
			copyFileSync( join( pkgDir, 'files', file ), join( destDir, file ) );
			faces.push( {
				fontFamily: name,
				fontStyle: style,
				fontWeight: weight.trim(),
				fontDisplay: 'swap',
				src: [ `file:./assets/fonts/${ slug }/${ file }` ],
				unicodeRange: range.trim(),
			} );
		}
	}

	copyFileSync( join( pkgDir, 'LICENSE' ), join( destDir, 'LICENSE.txt' ) );
	out[ slug ] = { name, fontFamily: `"${ name }", ${ fallback }`, fontFace: faces };
	console.log( `${ slug }: ${ faces.length } faces` );
}

writeFileSync( catalogue, JSON.stringify( out, null, '\t' ) + '\n' );
console.log( `Wrote ${ catalogue }` );
