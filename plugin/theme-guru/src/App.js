import {
	useEffect,
	useMemo,
	useRef,
	useState,
	useCallback,
} from '@wordpress/element';
import { Button, Notice, Spinner } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { api, errorMessage } from './api';
import { setIn, isEqual, previewVars } from './utils/settings';
import { derivePalette } from './utils/color';
import PreviewFrame from './components/PreviewFrame';
import ThemeGate from './components/ThemeGate';
import StartStep from './steps/StartStep';
import ColorsStep from './steps/ColorsStep';
import FontsStep from './steps/FontsStep';
import LookStep from './steps/LookStep';
import HeaderFooterStep from './steps/HeaderFooterStep';
import DetailsStep from './steps/DetailsStep';
import ReviewStep from './steps/ReviewStep';
import HistoryPanel from './panels/HistoryPanel';
import TransferPanel from './panels/TransferPanel';
import HelpPanel from './panels/HelpPanel';

const SCREENS = {
	start: {
		label: () => __( 'Start', 'theme-guru' ),
		tab: () => __( 'Starter sites', 'theme-guru' ),
		Component: StartStep,
	},
	colors: {
		label: () => __( 'Colours', 'theme-guru' ),
		Component: ColorsStep,
	},
	fonts: { label: () => __( 'Fonts', 'theme-guru' ), Component: FontsStep },
	look: {
		label: () => __( 'Look & feel', 'theme-guru' ),
		Component: LookStep,
	},
	header: {
		label: () => __( 'Header & footer', 'theme-guru' ),
		Component: HeaderFooterStep,
	},
	details: {
		label: () => __( 'Your details', 'theme-guru' ),
		Component: DetailsStep,
	},
	review: {
		label: () => __( 'Publish', 'theme-guru' ),
		Component: ReviewStep,
	},
	history: {
		label: () => __( 'History', 'theme-guru' ),
		Component: HistoryPanel,
		noPreview: false,
	},
	transfer: {
		label: () => __( 'Export / import', 'theme-guru' ),
		Component: TransferPanel,
	},
	help: { label: () => __( 'Help', 'theme-guru' ), Component: HelpPanel },
};
const WIZARD = [
	'start',
	'colors',
	'fonts',
	'look',
	'header',
	'details',
	'review',
];
const DASHBOARD = [
	'colors',
	'fonts',
	'look',
	'header',
	'details',
	'start',
	'history',
	'transfer',
	'help',
];

function pickSite( s ) {
	return {
		title: s.title,
		description: s.description,
		logo_id: s.logo_id,
		logo_url: s.logo_url,
	};
}

export default function App() {
	const [ state, setRawState ] = useState( null );
	const [ draft, setDraft ] = useState( null );
	const [ site, setSite ] = useState( null );
	const [ loadError, setLoadError ] = useState( '' );
	const [ wizard, setWizard ] = useState( false );
	const [ screen, setScreen ] = useState( 'start' );
	const [ notice, setNotice ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ finished, setFinished ] = useState( false );

	const { presets } = window.themeGuru;

	useEffect( () => {
		api.state()
			.then( ( s ) => {
				setRawState( s );
				setDraft( s.settings );
				setSite( pickSite( s.site ) );
				setWizard( ! s.setup_complete );
				setScreen( s.setup_complete ? 'colors' : 'start' );
			} )
			.catch( ( e ) => setLoadError( errorMessage( e ) ) );
	}, [] );

	const stateRef = useRef( null );
	useEffect( () => {
		stateRef.current = state;
	}, [ state ] );

	/** Server state changed; if the published design changed, follow it. */
	const setState = useCallback( ( next ) => {
		if (
			! stateRef.current ||
			! isEqual( stateRef.current.settings, next.settings )
		) {
			setDraft( next.settings );
		}
		stateRef.current = next;
		setRawState( next );
	}, [] );

	const notify = useCallback( ( message, status = 'success' ) => {
		setNotice( { message, status, id: Date.now() } );
	}, [] );

	useEffect( () => {
		if ( notice?.status === 'success' ) {
			const t = setTimeout( () => setNotice( null ), 7000 );
			return () => clearTimeout( t );
		}
	}, [ notice ] );

	const siteDirty =
		state && site && ! isEqual( site, pickSite( state.site ) );
	const isDirty = !! (
		state &&
		draft &&
		( ! isEqual( draft, state.settings ) || siteDirty )
	);

	useEffect( () => {
		const warn = ( e ) => {
			if ( isDirty ) {
				e.preventDefault();
				e.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ isDirty ] );

	const vars = useMemo(
		() =>
			draft
				? previewVars(
						draft,
						derivePalette( draft.colors ),
						presets.fonts,
						presets.pairings
					)
				: {},
		[ draft, presets ]
	);

	if ( loadError ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ __( 'Theme Guru could not load:', 'theme-guru' ) }{ ' ' }
				{ loadError }
			</Notice>
		);
	}
	if ( ! state || ! draft ) {
		return (
			<div className="tg-loading">
				<Spinner />
			</div>
		);
	}
	if ( ! state.theme.active ) {
		return <ThemeGate state={ state } setState={ setState } />;
	}

	const update = ( path, value ) =>
		setDraft( ( d ) => setIn( d, path, value ) );

	const publish = async ( completeSetup = false ) => {
		setBusy( true );
		try {
			if ( siteDirty ) {
				await api.saveSite( {
					title: site.title,
					description: site.description,
					site_logo: site.logo_id || 0,
				} );
			}
			const next = await api.publish( draft, completeSetup );
			setRawState( next );
			setDraft( next.settings );
			setSite( pickSite( next.site ) );
			if ( completeSetup ) {
				setFinished( true );
				setNotice( null );
			} else {
				notify(
					__( 'Published! Your changes are now live.', 'theme-guru' )
				);
			}
		} catch ( e ) {
			notify( errorMessage( e ), 'error' );
		}
		setBusy( false );
	};

	const discard = () => {
		setDraft( state.settings );
		setSite( pickSite( state.site ) );
		notify( __( 'Unpublished changes discarded.', 'theme-guru' ), 'info' );
	};

	const onResetOverride = async ( target ) => {
		try {
			setState( await api.resetOverride( target ) );
			notify(
				__(
					'Done. Theme Guru’s design is used again. A backup was saved in History.',
					'theme-guru'
				)
			);
		} catch ( e ) {
			notify( errorMessage( e ), 'error' );
		}
	};

	const exitWizard = async () => {
		if ( ! state.setup_complete ) {
			try {
				setRawState( await api.setupComplete( true ) );
			} catch {
				// Not critical: the wizard can be closed anyway.
			}
		}
		setWizard( false );
		setFinished( false );
		setScreen( 'colors' );
	};

	const steps = wizard ? WIZARD : DASHBOARD;
	const index = steps.indexOf( screen );
	const { Component } = SCREENS[ screen ];
	const goTo = ( key ) => {
		setScreen( key );
		document.querySelector( '.tg-panel' )?.scrollTo( { top: 0 } );
	};
	const next = () => goTo( steps[ Math.min( index + 1, steps.length - 1 ) ] );
	const back = () => goTo( steps[ Math.max( index - 1, 0 ) ] );

	if ( finished ) {
		return (
			<div className="tg-gate">
				<div className="tg-gate__card">
					<span className="tg-gate__icon" aria-hidden="true">
						🎉
					</span>
					<h2>{ __( 'Your new design is live!', 'theme-guru' ) }</h2>
					<p>
						{ __(
							'Next, replace the sample text and pictures with your own. Click any page, then click the words to type over them.',
							'theme-guru'
						) }
					</p>
					<div className="tg-row tg-row--center">
						<Button
							variant="primary"
							href={ state.site.home }
							target="_blank"
						>
							{ __( 'View my site', 'theme-guru' ) }
						</Button>
						<Button
							variant="secondary"
							href={ window.themeGuru.urls.pages }
						>
							{ __( 'Edit my pages', 'theme-guru' ) }
						</Button>
						<Button variant="tertiary" onClick={ exitWizard }>
							{ __( 'Keep designing', 'theme-guru' ) }
						</Button>
					</div>
				</div>
			</div>
		);
	}

	const shared = {
		state,
		setState,
		draft,
		setDraft,
		update,
		site,
		setSite,
		notify,
		isDirty,
		onResetOverride,
		isWizard: wizard,
		onNext: next,
		goTo,
		busy,
		onPublish: () => publish( true ),
		onRestartWizard: () => {
			setWizard( true );
			goTo( 'start' );
		},
	};

	return (
		<div className={ `tg-app ${ wizard ? 'is-wizard' : 'is-dashboard' }` }>
			<header className="tg-topbar">
				<div className="tg-brand">
					<span
						className="dashicons dashicons-art"
						aria-hidden="true"
					/>{ ' ' }
					Theme Guru
				</div>
				<nav
					className="tg-tabs"
					aria-label={
						wizard
							? __( 'Setup steps', 'theme-guru' )
							: __( 'Design sections', 'theme-guru' )
					}
				>
					{ steps.map( ( key, i ) => (
						<button
							key={ key }
							type="button"
							className={ `tg-tab${ key === screen ? ' is-active' : '' }${ wizard && i < index ? ' is-done' : '' }` }
							aria-current={ key === screen ? 'step' : undefined }
							onClick={ () => goTo( key ) }
						>
							{ wizard && (
								<span className="tg-tab__num">
									{ i < index ? '✓' : i + 1 }
								</span>
							) }
							{ ! wizard && SCREENS[ key ].tab
								? SCREENS[ key ].tab()
								: SCREENS[ key ].label() }
						</button>
					) ) }
				</nav>
				<div className="tg-topbar__actions">
					{ wizard ? (
						<Button variant="tertiary" onClick={ exitWizard }>
							{ state.setup_complete
								? __( 'Exit wizard', 'theme-guru' )
								: __( 'Skip setup', 'theme-guru' ) }
						</Button>
					) : (
						<>
							{ isDirty && (
								<span className="tg-dirty">
									{ __(
										'Unpublished changes',
										'theme-guru'
									) }
								</span>
							) }
							<Button
								variant="tertiary"
								onClick={ discard }
								disabled={ ! isDirty || busy }
							>
								{ __( 'Discard', 'theme-guru' ) }
							</Button>
							<Button
								variant="primary"
								onClick={ () => publish( false ) }
								disabled={ ! isDirty || busy }
								isBusy={ busy }
							>
								{ __( 'Publish', 'theme-guru' ) }
							</Button>
						</>
					) }
				</div>
			</header>

			{ notice && (
				<Notice
					status={ notice.status }
					onRemove={ () => setNotice( null ) }
					className="tg-toast"
				>
					{ notice.message }
				</Notice>
			) }

			<div className="tg-body">
				<main className="tg-panel">
					<Component { ...shared } />
					{ wizard && (
						<div className="tg-wizard-nav">
							<Button
								variant="secondary"
								onClick={ back }
								disabled={ index === 0 }
							>
								{ __( 'Back', 'theme-guru' ) }
							</Button>
							<span className="tg-muted">
								{ sprintf(
									/* translators: 1: current step, 2: total steps */
									__( 'Step %1$d of %2$d', 'theme-guru' ),
									index + 1,
									steps.length
								) }
							</span>
							{ index < steps.length - 1 ? (
								<Button variant="primary" onClick={ next }>
									{ __( 'Next', 'theme-guru' ) }
								</Button>
							) : (
								<Button
									variant="primary"
									onClick={ () => publish( true ) }
									isBusy={ busy }
									disabled={ busy }
								>
									{ __( 'Publish', 'theme-guru' ) }
								</Button>
							) }
						</div>
					) }
				</main>
				<PreviewFrame
					draft={ draft }
					vars={ vars }
					previewUrl={ state.preview_url }
					previewPages={ state.preview_pages }
				/>
			</div>
		</div>
	);
}
