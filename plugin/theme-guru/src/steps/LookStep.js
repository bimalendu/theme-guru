import { RangeControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Section, { StepIntro } from '../components/Section';
import OptionGrid from '../components/OptionGrid';

const RADIUS = { sharp: 0, soft: 8, round: 20 };

export default function LookStep( { draft, update } ) {
	const { primary } = draft.colors;
	const layout = draft.layout;

	const shape = ( radius ) => (
		<span
			className="tg-shape"
			style={ { borderRadius: radius, borderColor: primary } }
		/>
	);
	const button = ( style ) => (
		<span
			className="tg-sample-button"
			style={ {
				background: style === 'outline' ? 'transparent' : primary,
				color: style === 'outline' ? primary : '#fff',
				borderColor: primary,
				borderRadius:
					style === 'pill' ? 999 : RADIUS[ layout.roundness ],
			} }
		>
			{ __( 'Click me', 'theme-guru' ) }
		</span>
	);
	const spacing = ( gap ) => (
		<span className="tg-spacing" style={ { gap } }>
			<span />
			<span />
			<span />
		</span>
	);

	return (
		<div className="tg-step">
			<StepIntro title={ __( 'Look and feel', 'theme-guru' ) }>
				{ __(
					'Small details that change the personality of your site.',
					'theme-guru'
				) }
			</StepIntro>

			<Section
				title={ __( 'Corners', 'theme-guru' ) }
				help={ __( 'For pictures, boxes and buttons.', 'theme-guru' ) }
			>
				<OptionGrid
					label={ __( 'Corners', 'theme-guru' ) }
					columns={ 3 }
					value={ layout.roundness }
					onChange={ ( v ) => update( [ 'layout', 'roundness' ], v ) }
					options={ [
						{
							value: 'sharp',
							label: __( 'Sharp', 'theme-guru' ),
							preview: shape( 0 ),
						},
						{
							value: 'soft',
							label: __( 'Soft', 'theme-guru' ),
							preview: shape( 8 ),
						},
						{
							value: 'round',
							label: __( 'Round', 'theme-guru' ),
							preview: shape( 20 ),
						},
					] }
				/>
			</Section>

			<Section title={ __( 'Buttons', 'theme-guru' ) }>
				<OptionGrid
					label={ __( 'Button style', 'theme-guru' ) }
					columns={ 3 }
					value={ layout.buttons }
					onChange={ ( v ) => update( [ 'layout', 'buttons' ], v ) }
					options={ [
						{
							value: 'filled',
							label: __( 'Filled', 'theme-guru' ),
							preview: button( 'filled' ),
						},
						{
							value: 'outline',
							label: __( 'Outline', 'theme-guru' ),
							preview: button( 'outline' ),
						},
						{
							value: 'pill',
							label: __( 'Pill', 'theme-guru' ),
							preview: button( 'pill' ),
						},
					] }
				/>
			</Section>

			<Section
				title={ __( 'Spacing', 'theme-guru' ) }
				help={ __(
					'How much breathing room there is between sections.',
					'theme-guru'
				) }
			>
				<OptionGrid
					label={ __( 'Spacing', 'theme-guru' ) }
					columns={ 3 }
					value={ layout.spacing }
					onChange={ ( v ) => update( [ 'layout', 'spacing' ], v ) }
					options={ [
						{
							value: 'compact',
							label: __( 'Compact', 'theme-guru' ),
							preview: spacing( 3 ),
						},
						{
							value: 'comfortable',
							label: __( 'Comfortable', 'theme-guru' ),
							preview: spacing( 7 ),
						},
						{
							value: 'airy',
							label: __( 'Airy', 'theme-guru' ),
							preview: spacing( 12 ),
						},
					] }
				/>
			</Section>

			<Section title={ __( 'Page width', 'theme-guru' ) }>
				<RangeControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Text width', 'theme-guru' ) }
					help={ __(
						'How wide paragraphs can get. Around 700 is the easiest to read.',
						'theme-guru'
					) }
					value={ layout.content_width }
					min={ 560 }
					max={ 1000 }
					step={ 20 }
					onChange={ ( v ) =>
						update( [ 'layout', 'content_width' ], v ?? 720 )
					}
				/>
				<RangeControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Wide sections', 'theme-guru' ) }
					help={ __(
						'How wide pictures, columns and wide sections can get.',
						'theme-guru'
					) }
					value={ layout.wide_width }
					min={ 900 }
					max={ 1600 }
					step={ 20 }
					onChange={ ( v ) =>
						update( [ 'layout', 'wide_width' ], v ?? 1200 )
					}
				/>
			</Section>
		</div>
	);
}
