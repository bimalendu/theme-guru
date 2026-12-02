/**
 * Small immutable helpers for the settings object.
 */

export function setIn( obj, path, value ) {
	const [ head, ...rest ] = path;
	return {
		...obj,
		[ head ]: rest.length
			? setIn( obj?.[ head ] || {}, rest, value )
			: value,
	};
}

export function isEqual( a, b ) {
	return JSON.stringify( a ) === JSON.stringify( b );
}

/**
 * Apply only the *design* parts of a starter (keeps the user's own details).
 *
 * The starter's header button (e.g. "Book a table" → /contact/) is only copied
 * when its pages were imported, so it never points at a page that doesn't exist.
 *
 * @param {Object}  current    Current settings.
 * @param {Object}  starter    Starter settings (fully sanitised).
 * @param {boolean} withButton Also copy the header button.
 * @return {Object} Merged settings.
 */
export function applyStarterDesign( current, starter, withButton = false ) {
	return {
		...current,
		palette: starter.palette,
		colors: { ...starter.colors },
		fonts: { ...starter.fonts },
		layout: { ...starter.layout },
		header: {
			...current.header,
			variant: starter.header.variant,
			...( withButton && starter.header.button_label
				? {
						button_label: starter.header.button_label,
						button_url: starter.header.button_url,
					}
				: {} ),
		},
		footer: { ...current.footer, variant: starter.footer.variant },
	};
}

const RADIUS = {
	sharp: [ '0px', '0px', '0px', '0px' ],
	soft: [ '4px', '10px', '18px', '8px' ],
	round: [ '8px', '20px', '32px', '14px' ],
};

/**
 * CSS custom properties for the instant preview.
 *
 * @param {Object} settings Settings.
 * @param {Object} palette  Derived palette.
 * @param {Object} fonts    Font catalogue.
 * @param {Array}  pairings Pairings.
 * @return {Object} CSS variable map.
 */
export function previewVars( settings, palette, fonts, pairings ) {
	const vars = {};
	Object.entries( palette ).forEach( ( [ slug, hex ] ) => {
		vars[ `--wp--preset--color--${ slug }` ] = hex;
	} );
	const pairing =
		pairings.find( ( p ) => p.id === settings.fonts.pairing ) ||
		pairings[ 0 ];
	if ( pairing ) {
		vars[ '--wp--preset--font-family--heading' ] =
			fonts[ pairing.heading ]?.fontFamily;
		vars[ '--wp--preset--font-family--body' ] =
			fonts[ pairing.body ]?.fontFamily;
	}
	vars[ '--wp--style--global--content-size' ] =
		`${ settings.layout.content_width }px`;
	vars[ '--wp--style--global--wide-size' ] =
		`${ settings.layout.wide_width }px`;
	const [ small, medium, large, button ] =
		RADIUS[ settings.layout.roundness ] || RADIUS.soft;
	vars[ '--wp--custom--radius--small' ] = small;
	vars[ '--wp--custom--radius--medium' ] = medium;
	vars[ '--wp--custom--radius--large' ] = large;
	vars[ '--wp--custom--radius--button' ] =
		settings.layout.buttons === 'pill' ? '999px' : button;
	return vars;
}
