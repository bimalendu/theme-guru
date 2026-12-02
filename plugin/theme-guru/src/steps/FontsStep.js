import { __ } from '@wordpress/i18n';
import Section, { StepIntro } from '../components/Section';
import OptionGrid from '../components/OptionGrid';

export default function FontsStep( { draft, update } ) {
	const { pairings, fonts } = window.themeGuru.presets;
	const scale =
		{ small: 0.92, medium: 1, large: 1.1 }[ draft.fonts.size ] || 1;

	return (
		<div className="tg-step">
			<StepIntro title={ __( 'Choose your fonts', 'theme-guru' ) }>
				{ __(
					'Each option pairs a font for headings with one for regular text. All fonts are stored on your own site, so they load fast and respect visitors’ privacy.',
					'theme-guru'
				) }
			</StepIntro>

			<Section>
				<OptionGrid
					label={ __( 'Font pairings', 'theme-guru' ) }
					columns={ 2 }
					value={ draft.fonts.pairing }
					onChange={ ( v ) => update( [ 'fonts', 'pairing' ], v ) }
					options={ pairings.map( ( p ) => ( {
						value: p.id,
						label: p.name,
						description: p.description,
						preview: (
							<span
								className="tg-font-preview"
								style={ {
									color: draft.colors.foreground,
									background: draft.colors.background,
								} }
							>
								<span
									className="tg-font-preview__heading"
									style={ {
										fontFamily:
											fonts[ p.heading ]?.fontFamily,
										fontSize: `${ 1.5 * scale }em`,
									} }
								>
									{ __( 'Welcome', 'theme-guru' ) }
								</span>
								<span
									className="tg-font-preview__body"
									style={ {
										fontFamily: fonts[ p.body ]?.fontFamily,
										fontSize: `${ 0.85 * scale }em`,
									} }
								>
									{ __(
										'The quick brown fox jumps over the lazy dog.',
										'theme-guru'
									) }
								</span>
							</span>
						),
					} ) ) }
				/>
			</Section>

			<Section
				title={ __( 'Text size', 'theme-guru' ) }
				help={ __(
					'Larger text is easier to read, especially on phones.',
					'theme-guru'
				) }
			>
				<OptionGrid
					label={ __( 'Text size', 'theme-guru' ) }
					columns={ 3 }
					value={ draft.fonts.size }
					onChange={ ( v ) => update( [ 'fonts', 'size' ], v ) }
					options={ [
						{
							value: 'small',
							label: __( 'Smaller', 'theme-guru' ),
							preview: <span style={ { fontSize: 14 } }>Aa</span>,
						},
						{
							value: 'medium',
							label: __( 'Normal', 'theme-guru' ),
							preview: <span style={ { fontSize: 18 } }>Aa</span>,
						},
						{
							value: 'large',
							label: __( 'Larger', 'theme-guru' ),
							preview: <span style={ { fontSize: 22 } }>Aa</span>,
						},
					] }
				/>
			</Section>
		</div>
	);
}
