import { TextControl, ToggleControl, Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Section, { StepIntro } from '../components/Section';
import OptionGrid from '../components/OptionGrid';
import OverrideNotice from '../components/OverrideNotice';

/* Tiny drawings of each layout, coloured with the user's palette. */
function Mock( { children, bg, height = 44 } ) {
	return (
		<span className="tg-mock" style={ { background: bg, height } }>
			{ children }
		</span>
	);
}
const Bar = ( { w, c, h = 6 } ) => (
	<span
		className="tg-mock__bar"
		style={ { width: w, background: c, height: h } }
	/>
);

export default function HeaderFooterStep( {
	draft,
	update,
	state,
	onResetOverride,
} ) {
	const c = draft.colors;
	const urls = window.themeGuru.urls;

	const headerOptions = [
		{
			value: 'classic',
			label: __( 'Classic', 'theme-guru' ),
			description: __(
				'Logo on the left, menu on the right',
				'theme-guru'
			),
			preview: (
				<Mock bg={ c.background }>
					<span className="tg-mock__row">
						<Bar w={ 40 } c={ c.foreground } h={ 8 } />
						<span className="tg-mock__row tg-gap">
							<Bar w={ 16 } c={ c.foreground } />
							<Bar w={ 16 } c={ c.foreground } />
							<Bar w={ 16 } c={ c.foreground } />
						</span>
					</span>
				</Mock>
			),
		},
		{
			value: 'centered',
			label: __( 'Centred', 'theme-guru' ),
			description: __(
				'Logo in the middle, menu underneath',
				'theme-guru'
			),
			preview: (
				<Mock bg={ c.background } height={ 52 }>
					<span className="tg-mock__col">
						<Bar w={ 50 } c={ c.foreground } h={ 8 } />
						<span className="tg-mock__row tg-gap">
							<Bar w={ 14 } c={ c.foreground } />
							<Bar w={ 14 } c={ c.foreground } />
							<Bar w={ 14 } c={ c.foreground } />
						</span>
					</span>
				</Mock>
			),
		},
		{
			value: 'banner',
			label: __( 'Coloured bar', 'theme-guru' ),
			description: __( 'Bold strip in your main colour', 'theme-guru' ),
			preview: (
				<Mock bg={ c.primary }>
					<span className="tg-mock__row">
						<Bar w={ 40 } c="#fff" h={ 8 } />
						<span className="tg-mock__row tg-gap">
							<Bar w={ 16 } c="#fff" />
							<Bar w={ 16 } c="#fff" />
						</span>
					</span>
				</Mock>
			),
		},
		{
			value: 'minimal',
			label: __( 'Minimal', 'theme-guru' ),
			description: __( 'Just your name and a menu button', 'theme-guru' ),
			preview: (
				<Mock bg={ c.background }>
					<span className="tg-mock__row">
						<Bar w={ 40 } c={ c.foreground } h={ 8 } />
						<span
							className="tg-mock__burger"
							style={ { color: c.foreground } }
						>
							☰
						</span>
					</span>
				</Mock>
			),
		},
	];

	const footerOptions = [
		{
			value: 'simple',
			label: __( 'Simple', 'theme-guru' ),
			description: __( 'One tidy line', 'theme-guru' ),
			preview: (
				<Mock bg={ c.background }>
					<span className="tg-mock__row">
						<Bar w={ 50 } c={ c.foreground } />
						<Bar w={ 40 } c={ c.foreground } />
					</span>
				</Mock>
			),
		},
		{
			value: 'columns',
			label: __( 'Three columns', 'theme-guru' ),
			description: __( 'About, links and contact details', 'theme-guru' ),
			preview: (
				<Mock bg={ c.background } height={ 52 }>
					<span
						className="tg-mock__row tg-gap"
						style={ { alignItems: 'flex-start' } }
					>
						<span className="tg-mock__col">
							<Bar w={ 30 } c={ c.foreground } h={ 7 } />
							<Bar w={ 26 } c={ c.foreground } />
						</span>
						<span className="tg-mock__col">
							<Bar w={ 20 } c={ c.foreground } />
							<Bar w={ 20 } c={ c.foreground } />
						</span>
						<span className="tg-mock__col">
							<Bar w={ 24 } c={ c.foreground } />
							<Bar w={ 24 } c={ c.foreground } />
						</span>
					</span>
				</Mock>
			),
		},
		{
			value: 'cta',
			label: __( 'Big call to action', 'theme-guru' ),
			description: __(
				'A coloured invitation to get in touch',
				'theme-guru'
			),
			preview: (
				<Mock bg={ c.primary } height={ 52 }>
					<span className="tg-mock__col">
						<Bar w={ 70 } c="#fff" h={ 8 } />
						<span
							className="tg-mock__pill"
							style={ { borderColor: '#fff' } }
						/>
					</span>
				</Mock>
			),
		},
	];

	return (
		<div className="tg-step">
			<StepIntro title={ __( 'Header and footer', 'theme-guru' ) }>
				{ __(
					'The header sits at the top of every page, the footer at the bottom.',
					'theme-guru'
				) }
			</StepIntro>

			<Section title={ __( 'Header style', 'theme-guru' ) }>
				<OverrideNotice
					target="header"
					overrides={ state.overrides }
					onReset={ onResetOverride }
				/>
				<OptionGrid
					label={ __( 'Header style', 'theme-guru' ) }
					value={ draft.header.variant }
					onChange={ ( v ) => update( [ 'header', 'variant' ], v ) }
					options={ headerOptions }
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						'Keep the header visible while scrolling',
						'theme-guru'
					) }
					checked={ draft.header.sticky }
					onChange={ ( v ) => update( [ 'header', 'sticky' ], v ) }
				/>
			</Section>

			<Section
				title={ __( 'Header button (optional)', 'theme-guru' ) }
				help={ __(
					'A button next to your menu, like “Book now” or “Get a quote”. Leave empty for no button.',
					'theme-guru'
				) }
			>
				<div className="tg-two">
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Button text', 'theme-guru' ) }
						value={ draft.header.button_label }
						placeholder={ __( 'Book now', 'theme-guru' ) }
						onChange={ ( v ) =>
							update( [ 'header', 'button_label' ], v )
						}
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Button goes to', 'theme-guru' ) }
						value={ draft.header.button_url }
						placeholder="/contact/"
						help={ __(
							'A page address, e.g. /contact/ or a full web address.',
							'theme-guru'
						) }
						onChange={ ( v ) =>
							update( [ 'header', 'button_url' ], v )
						}
					/>
				</div>
			</Section>

			<Section
				title={ __( 'Your menu', 'theme-guru' ) }
				help={ __(
					'Your menu lists your pages automatically. To choose which pages appear, or change their order, edit the menu.',
					'theme-guru'
				) }
			>
				<div className="tg-row">
					<Button
						variant="secondary"
						href={ urls.navigation }
						target="_blank"
					>
						{ __( 'Edit my menu', 'theme-guru' ) }
					</Button>
					<Button
						variant="tertiary"
						href={ urls.pages }
						target="_blank"
					>
						{ __( 'Manage my pages', 'theme-guru' ) }
					</Button>
				</div>
			</Section>

			<Section title={ __( 'Footer style', 'theme-guru' ) }>
				<OverrideNotice
					target="footer"
					overrides={ state.overrides }
					onReset={ onResetOverride }
				/>
				<OptionGrid
					label={ __( 'Footer style', 'theme-guru' ) }
					columns={ 3 }
					value={ draft.footer.variant }
					onChange={ ( v ) => update( [ 'footer', 'variant' ], v ) }
					options={ footerOptions }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Footer note (optional)', 'theme-guru' ) }
					value={ draft.footer.note }
					placeholder={ __(
						'e.g. Registered company no. 12345',
						'theme-guru'
					) }
					onChange={ ( v ) => update( [ 'footer', 'note' ], v ) }
				/>
			</Section>

			{ draft.footer.variant === 'cta' && (
				<Section
					title={ __( 'Call to action', 'theme-guru' ) }
					help={ __(
						'Leave any box empty to use the suggested wording.',
						'theme-guru'
					) }
				>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Heading', 'theme-guru' ) }
						value={ draft.footer.cta_heading }
						placeholder={ __(
							'Ready to get started?',
							'theme-guru'
						) }
						onChange={ ( v ) =>
							update( [ 'footer', 'cta_heading' ], v )
						}
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Text', 'theme-guru' ) }
						value={ draft.footer.cta_text }
						placeholder={ __(
							'We would love to hear from you. Get in touch today.',
							'theme-guru'
						) }
						onChange={ ( v ) =>
							update( [ 'footer', 'cta_text' ], v )
						}
					/>
					<div className="tg-two">
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Button text', 'theme-guru' ) }
							value={ draft.footer.cta_label }
							placeholder={ __( 'Contact us', 'theme-guru' ) }
							onChange={ ( v ) =>
								update( [ 'footer', 'cta_label' ], v )
							}
						/>
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Button goes to', 'theme-guru' ) }
							value={ draft.footer.cta_url }
							placeholder="/contact/"
							onChange={ ( v ) =>
								update( [ 'footer', 'cta_url' ], v )
							}
						/>
					</div>
				</Section>
			) }
		</div>
	);
}
