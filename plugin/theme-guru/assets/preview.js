/**
 * Runs inside the live-preview iframe only.
 *
 * - Keeps clicks inside the preview (adds the preview query args to same-site links).
 * - Applies colour/font changes instantly when the wizard posts them, before the
 *   full refresh arrives.
 * - Tells the wizard which page is showing.
 */
( function () {
	const config = window.themeGuruPreview || {};
	const query = config.query || {};

	function withPreviewArgs( href ) {
		try {
			const url = new URL( href, window.location.href );
			if (
				url.origin !== window.location.origin ||
				url.pathname.indexOf( '/wp-admin' ) !== -1
			) {
				return null;
			}
			Object.keys( query ).forEach( function ( key ) {
				url.searchParams.set( key, query[ key ] );
			} );
			return url.toString();
		} catch {
			return null;
		}
	}

	document.addEventListener(
		'click',
		function ( event ) {
			const link =
				event.target.closest && event.target.closest( 'a[href]' );
			if ( ! link || link.getAttribute( 'href' ).charAt( 0 ) === '#' ) {
				return;
			}
			const next = withPreviewArgs( link.href );
			event.preventDefault();
			if ( next ) {
				window.location.href = next;
			}
		},
		true
	);

	// Forms (e.g. search) keep the preview args too.
	document.addEventListener(
		'submit',
		function ( event ) {
			const form = event.target;
			Object.keys( query ).forEach( function ( key ) {
				if ( ! form.querySelector( 'input[name="' + key + '"]' ) ) {
					const input = document.createElement( 'input' );
					input.type = 'hidden';
					input.name = key;
					input.value = query[ key ];
					form.appendChild( input );
				}
			} );
		},
		true
	);

	window.addEventListener( 'message', function ( event ) {
		if (
			event.origin !== window.location.origin ||
			! event.data ||
			event.data.type !== 'theme-guru:vars'
		) {
			return;
		}
		const root = document.documentElement;
		Object.keys( event.data.vars || {} ).forEach( function ( name ) {
			if ( name.indexOf( '--wp--' ) === 0 ) {
				root.style.setProperty( name, event.data.vars[ name ] );
			}
		} );
	} );

	if ( window.parent && window.parent !== window ) {
		const clean = new URL( window.location.href );
		Object.keys( query ).forEach( function ( key ) {
			clean.searchParams.delete( key );
		} );
		window.parent.postMessage(
			{
				type: 'theme-guru:location',
				url: clean.toString(),
				title: document.title,
			},
			window.location.origin
		);
	}
} )();
