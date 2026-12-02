/**
 * Live preview of the real site with the user's unsaved choices.
 *
 * Colours/fonts/sizes are pushed into the page instantly (CSS variables); then,
 * after a short pause, the draft is saved on the server and the page reloads so
 * layout changes (header style, footer, etc.) show exactly as they will look.
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { Button, SelectControl, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { desktop, tablet, mobile } from '@wordpress/icons';
import { api } from '../api';

const DEVICES = [
	{
		id: 'desktop',
		icon: desktop,
		label: () => __( 'Computer', 'theme-guru' ),
	},
	{ id: 'tablet', icon: tablet, label: () => __( 'Tablet', 'theme-guru' ) },
	{ id: 'mobile', icon: mobile, label: () => __( 'Phone', 'theme-guru' ) },
];

function withPreviewArgs( url, previewUrl, reload ) {
	const target = new URL( url, window.location.origin );
	const args = new URL( previewUrl, window.location.origin ).searchParams;
	args.forEach( ( value, key ) => target.searchParams.set( key, value ) );
	target.searchParams.set( 'tg_r', String( reload ) );
	return target.toString();
}

export default function PreviewFrame( {
	draft,
	previewUrl,
	previewPages = [],
	vars,
} ) {
	const iframe = useRef();
	const location = useRef( previewPages[ 0 ]?.url || '/' );
	const reloadCount = useRef( 0 );
	const saveCount = useRef( 0 );
	const [ src, setSrc ] = useState( null );
	const [ loading, setLoading ] = useState( true );
	const [ device, setDevice ] = useState( 'desktop' );
	const [ page, setPage ] = useState( location.current );

	const reload = () => {
		reloadCount.current++;
		setLoading( true );
		setSrc(
			withPreviewArgs( location.current, previewUrl, reloadCount.current )
		);
	};

	// Track where the visitor clicked to inside the preview.
	useEffect( () => {
		const onMessage = ( event ) => {
			if (
				event.origin === window.location.origin &&
				event.data?.type === 'theme-guru:location'
			) {
				location.current = event.data.url;
			}
		};
		window.addEventListener( 'message', onMessage );
		return () => window.removeEventListener( 'message', onMessage );
	}, [] );

	// Instant update via CSS variables.
	useEffect( () => {
		iframe.current?.contentWindow?.postMessage(
			{ type: 'theme-guru:vars', vars },
			window.location.origin
		);
	}, [ vars ] );

	// Save the draft and refresh (debounced). Runs immediately on first render.
	const first = useRef( true );
	useEffect( () => {
		const run = () => {
			const ticket = ++saveCount.current;
			api.draft( draft )
				.then( () => {
					if ( ticket === saveCount.current ) {
						reload();
					}
				} )
				.catch( () => setLoading( false ) );
		};
		if ( first.current ) {
			first.current = false;
			run();
			return;
		}
		const timer = setTimeout( run, 700 );
		return () => clearTimeout( timer );
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ JSON.stringify( draft ) ] );

	return (
		<div className="tg-preview">
			<div className="tg-preview__toolbar">
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Preview page', 'theme-guru' ) }
					hideLabelFromVision
					value={ page }
					options={ previewPages.map( ( p ) => ( {
						label: p.label,
						value: p.url,
					} ) ) }
					onChange={ ( url ) => {
						setPage( url );
						location.current = url;
						reload();
					} }
				/>
				<div
					className="tg-preview__devices"
					role="group"
					aria-label={ __( 'Screen size', 'theme-guru' ) }
				>
					{ DEVICES.map( ( d ) => (
						<Button
							key={ d.id }
							icon={ d.icon }
							label={ d.label() }
							isPressed={ device === d.id }
							onClick={ () => setDevice( d.id ) }
						/>
					) ) }
				</div>
				<Button
					variant="tertiary"
					href={ location.current }
					target="_blank"
				>
					{ __( 'Open site', 'theme-guru' ) }
				</Button>
			</div>
			<div className={ `tg-preview__stage is-${ device }` }>
				{ src && (
					<iframe
						ref={ iframe }
						title={ __(
							'Live preview of your site',
							'theme-guru'
						) }
						src={ src }
						onLoad={ () => {
							setLoading( false );
							iframe.current?.contentWindow?.postMessage(
								{ type: 'theme-guru:vars', vars },
								window.location.origin
							);
						} }
					/>
				) }
				{ loading && (
					<div className="tg-preview__loading">
						<Spinner />
						<span>{ __( 'Updating preview…', 'theme-guru' ) }</span>
					</div>
				) }
			</div>
		</div>
	);
}
