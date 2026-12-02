import { useState } from '@wordpress/element';
import { Button, Notice } from '@wordpress/components';
import { MediaUpload } from '@wordpress/media-utils';
import { __ } from '@wordpress/i18n';
import Section, { StepIntro } from '../components/Section';
import OptionGrid from '../components/OptionGrid';
import ColorField from '../components/ColorField';
import OverrideNotice from '../components/OverrideNotice';
import { readabilityIssues } from '../utils/color';
import { coloursFromLogo } from '../utils/logo-colors';

export default function ColorsStep( {
	draft,
	setDraft,
	site,
	setSite,
	state,
	onResetOverride,
	notify,
} ) {
	const palettes = window.themeGuru.presets.palettes;
	const [ working, setWorking ] = useState( false );
	const issues = readabilityIssues( draft.colors );

	const setColor = ( key, value ) => {
		setDraft( {
			...draft,
			palette: 'custom',
			colors: { ...draft.colors, [ key ]: value },
		} );
	};

	const fromLogo = async ( url ) => {
		setWorking( true );
		try {
			const colors = await coloursFromLogo( url );
			if ( colors ) {
				setDraft( { ...draft, palette: 'custom', colors } );
				notify(
					__(
						'Colours picked from your logo. Fine-tune them below if you like.',
						'theme-guru'
					)
				);
			} else {
				notify(
					__(
						'We couldn’t find clear colours in that picture. Try a palette instead.',
						'theme-guru'
					),
					'warning'
				);
			}
		} catch {
			notify(
				__(
					'We couldn’t read that picture. Try a different file.',
					'theme-guru'
				),
				'error'
			);
		}
		setWorking( false );
	};

	return (
		<div className="tg-step">
			<StepIntro title={ __( 'Choose your colours', 'theme-guru' ) }>
				{ __(
					'Pick a ready-made colour scheme. Every one has been chosen to look good together and be easy to read.',
					'theme-guru'
				) }
			</StepIntro>

			<OverrideNotice
				target="styles"
				overrides={ state.overrides }
				onReset={ onResetOverride }
			/>

			<Section>
				<OptionGrid
					label={ __( 'Colour schemes', 'theme-guru' ) }
					columns={ 3 }
					value={ draft.palette }
					onChange={ ( id ) => {
						const palette = palettes.find( ( p ) => p.id === id );
						setDraft( {
							...draft,
							palette: id,
							colors: { ...palette.colors },
						} );
					} }
					options={ palettes.map( ( p ) => ( {
						value: p.id,
						label: p.name,
						preview: (
							<span
								className="tg-palette-preview"
								style={ { background: p.colors.background } }
							>
								<span style={ { color: p.colors.foreground } }>
									Aa
								</span>
								<span
									className="tg-dot"
									style={ { background: p.colors.primary } }
								/>
								<span
									className="tg-dot"
									style={ { background: p.colors.accent } }
								/>
							</span>
						),
					} ) ) }
				/>
			</Section>

			<Section
				title={ __( 'Match my logo', 'theme-guru' ) }
				help={ __(
					'Upload your logo and we’ll pick colours from it automatically.',
					'theme-guru'
				) }
			>
				<MediaUpload
					allowedTypes={ [ 'image' ] }
					value={ site.logo_id }
					onSelect={ ( media ) => {
						setSite( {
							...site,
							logo_id: media.id,
							logo_url: media.sizes?.medium?.url || media.url,
						} );
						fromLogo( media.url );
					} }
					render={ ( { open } ) => (
						<div className="tg-row">
							{ site.logo_url && (
								<>
									<img
										className="tg-logo-thumb"
										src={ site.logo_url }
										alt=""
									/>
									<Button
										variant="secondary"
										isBusy={ working }
										onClick={ () =>
											fromLogo( site.logo_url )
										}
									>
										{ __(
											'Use colours from my logo',
											'theme-guru'
										) }
									</Button>
								</>
							) }
							<Button
								variant={
									site.logo_url ? 'tertiary' : 'secondary'
								}
								onClick={ open }
							>
								{ site.logo_url
									? __(
											'Choose a different logo',
											'theme-guru'
										)
									: __( 'Upload my logo', 'theme-guru' ) }
							</Button>
						</div>
					) }
				/>
			</Section>

			<Section
				title={ __( 'Fine-tune', 'theme-guru' ) }
				help={ __(
					'Have exact brand colours? Click a swatch or type a colour code like #1d4ed8.',
					'theme-guru'
				) }
			>
				<ColorField
					label={ __( 'Main colour', 'theme-guru' ) }
					help={ __( 'Buttons, links and highlights', 'theme-guru' ) }
					value={ draft.colors.primary }
					onChange={ ( v ) => setColor( 'primary', v ) }
				/>
				<ColorField
					label={ __( 'Accent colour', 'theme-guru' ) }
					help={ __(
						'A second colour for small touches',
						'theme-guru'
					) }
					value={ draft.colors.accent }
					onChange={ ( v ) => setColor( 'accent', v ) }
				/>
				<ColorField
					label={ __( 'Background', 'theme-guru' ) }
					help={ __( 'The page colour', 'theme-guru' ) }
					value={ draft.colors.background }
					onChange={ ( v ) => setColor( 'background', v ) }
				/>
				<ColorField
					label={ __( 'Text', 'theme-guru' ) }
					help={ __( 'Headings and paragraphs', 'theme-guru' ) }
					value={ draft.colors.foreground }
					onChange={ ( v ) => setColor( 'foreground', v ) }
				/>
				{ issues.map( ( issue ) => (
					<Notice
						key={ issue.message }
						status={ issue.level }
						isDismissible={ false }
						className="tg-notice"
					>
						{ issue.message }
					</Notice>
				) ) }
				{ ! issues.length && (
					<p className="tg-ok">
						✓{ ' ' }
						{ __(
							'Great, these colours are easy to read.',
							'theme-guru'
						) }
					</p>
				) }
			</Section>
		</div>
	);
}
