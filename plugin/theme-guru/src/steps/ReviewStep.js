import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { StepIntro } from '../components/Section';
import { derivePalette } from '../utils/color';

const LABELS = {
	classic: () => __( 'Classic', 'theme-guru' ),
	centered: () => __( 'Centred', 'theme-guru' ),
	banner: () => __( 'Coloured bar', 'theme-guru' ),
	minimal: () => __( 'Minimal', 'theme-guru' ),
	simple: () => __( 'Simple', 'theme-guru' ),
	columns: () => __( 'Three columns', 'theme-guru' ),
	cta: () => __( 'Big call to action', 'theme-guru' ),
	sharp: () => __( 'Sharp corners', 'theme-guru' ),
	soft: () => __( 'Soft corners', 'theme-guru' ),
	round: () => __( 'Round corners', 'theme-guru' ),
	filled: () => __( 'filled buttons', 'theme-guru' ),
	outline: () => __( 'outline buttons', 'theme-guru' ),
	pill: () => __( 'pill buttons', 'theme-guru' ),
	compact: () => __( 'compact spacing', 'theme-guru' ),
	comfortable: () => __( 'comfortable spacing', 'theme-guru' ),
	airy: () => __( 'airy spacing', 'theme-guru' ),
};

export default function ReviewStep( { draft, site, goTo, onPublish, busy } ) {
	const { palettes, pairings } = window.themeGuru.presets;
	const palette = derivePalette( draft.colors );
	const paletteName =
		palettes.find( ( p ) => p.id === draft.palette )?.name ||
		__( 'Your own colours', 'theme-guru' );
	const pairing = pairings.find( ( p ) => p.id === draft.fonts.pairing );

	const rows = [
		{
			step: 'colors',
			label: __( 'Colours', 'theme-guru' ),
			value: paletteName,
			extra: (
				<span className="tg-swatches">
					{ [ 'background', 'foreground', 'primary', 'accent' ].map(
						( k ) => (
							<span
								key={ k }
								style={ { background: palette[ k ] } }
							/>
						)
					) }
				</span>
			),
		},
		{
			step: 'fonts',
			label: __( 'Fonts', 'theme-guru' ),
			value: pairing?.name,
		},
		{
			step: 'look',
			label: __( 'Look and feel', 'theme-guru' ),
			value: `${ LABELS[ draft.layout.roundness ]() }, ${ LABELS[ draft.layout.buttons ]() }, ${ LABELS[ draft.layout.spacing ]() }`,
		},
		{
			step: 'header',
			label: __( 'Header', 'theme-guru' ),
			value: LABELS[ draft.header.variant ](),
		},
		{
			step: 'header',
			label: __( 'Footer', 'theme-guru' ),
			value: LABELS[ draft.footer.variant ](),
		},
		{
			step: 'details',
			label: __( 'Site name', 'theme-guru' ),
			value: site.title || '—',
		},
	];

	return (
		<div className="tg-step">
			<StepIntro title={ __( 'Ready to go live?', 'theme-guru' ) }>
				{ __(
					'Here’s a summary of your choices. Publishing makes them visible to visitors. A backup of your previous design is saved automatically, so you can always go back.',
					'theme-guru'
				) }
			</StepIntro>
			<dl className="tg-summary">
				{ rows.map( ( row ) => (
					<div key={ row.label } className="tg-summary__row">
						<dt>{ row.label }</dt>
						<dd>
							{ row.extra } { row.value }
						</dd>
						<Button
							variant="link"
							onClick={ () => goTo( row.step ) }
						>
							{ __( 'Change', 'theme-guru' ) }
						</Button>
					</div>
				) ) }
			</dl>
			<Button
				variant="primary"
				className="tg-big-button"
				onClick={ onPublish }
				isBusy={ busy }
				disabled={ busy }
			>
				{ __( 'Publish my design', 'theme-guru' ) }
			</Button>
		</div>
	);
}
