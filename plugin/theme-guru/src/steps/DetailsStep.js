import { Button, TextControl, TextareaControl } from '@wordpress/components';
import { MediaUpload } from '@wordpress/media-utils';
import { __ } from '@wordpress/i18n';
import Section, { StepIntro } from '../components/Section';

const SOCIAL = [
	[ 'facebook', 'Facebook' ],
	[ 'instagram', 'Instagram' ],
	[ 'x', 'X (Twitter)' ],
	[ 'linkedin', 'LinkedIn' ],
	[ 'youtube', 'YouTube' ],
	[ 'tiktok', 'TikTok' ],
	[ 'pinterest', 'Pinterest' ],
	[ 'whatsapp', 'WhatsApp' ],
];

export default function DetailsStep( { draft, update, site, setSite } ) {
	return (
		<div className="tg-step">
			<StepIntro title={ __( 'Your details', 'theme-guru' ) }>
				{ __(
					'Your name, logo and contact details appear in the header and footer. Everything here is optional.',
					'theme-guru'
				) }
			</StepIntro>

			<Section title={ __( 'Name and logo', 'theme-guru' ) }>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Site name', 'theme-guru' ) }
					value={ site.title }
					onChange={ ( title ) => setSite( { ...site, title } ) }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Tagline', 'theme-guru' ) }
					help={ __(
						'A short line about what you do.',
						'theme-guru'
					) }
					value={ site.description }
					onChange={ ( description ) =>
						setSite( { ...site, description } )
					}
				/>
				<MediaUpload
					allowedTypes={ [ 'image' ] }
					value={ site.logo_id }
					onSelect={ ( media ) =>
						setSite( {
							...site,
							logo_id: media.id,
							logo_url: media.sizes?.medium?.url || media.url,
						} )
					}
					render={ ( { open } ) => (
						<div className="tg-row">
							{ site.logo_url ? (
								<img
									className="tg-logo-thumb"
									src={ site.logo_url }
									alt={ __( 'Your logo', 'theme-guru' ) }
								/>
							) : (
								<span className="tg-muted">
									{ __(
										'No logo yet. Your site name is shown instead.',
										'theme-guru'
									) }
								</span>
							) }
							<Button variant="secondary" onClick={ open }>
								{ site.logo_url
									? __( 'Change logo', 'theme-guru' )
									: __( 'Add a logo', 'theme-guru' ) }
							</Button>
							{ site.logo_url && (
								<Button
									variant="tertiary"
									isDestructive
									onClick={ () =>
										setSite( {
											...site,
											logo_id: 0,
											logo_url: '',
										} )
									}
								>
									{ __( 'Remove', 'theme-guru' ) }
								</Button>
							) }
						</div>
					) }
				/>
			</Section>

			<Section
				title={ __( 'Contact details', 'theme-guru' ) }
				help={ __(
					'Shown in the “Three columns” footer.',
					'theme-guru'
				) }
			>
				<div className="tg-two">
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="email"
						label={ __( 'Email', 'theme-guru' ) }
						value={ draft.contact.email }
						onChange={ ( v ) =>
							update( [ 'contact', 'email' ], v )
						}
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="tel"
						label={ __( 'Phone', 'theme-guru' ) }
						value={ draft.contact.phone }
						onChange={ ( v ) =>
							update( [ 'contact', 'phone' ], v )
						}
					/>
				</div>
				<TextareaControl
					__nextHasNoMarginBottom
					label={ __( 'Address', 'theme-guru' ) }
					rows={ 3 }
					value={ draft.contact.address }
					onChange={ ( v ) => update( [ 'contact', 'address' ], v ) }
				/>
			</Section>

			<Section
				title={ __( 'Social media', 'theme-guru' ) }
				help={ __(
					'Paste the web address of your profile. Icons appear in the footer.',
					'theme-guru'
				) }
			>
				<div className="tg-two">
					{ SOCIAL.map( ( [ key, label ] ) => (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							key={ key }
							type="url"
							label={ label }
							value={ draft.social[ key ] }
							placeholder="https://"
							onChange={ ( v ) => update( [ 'social', key ], v ) }
						/>
					) ) }
				</div>
			</Section>
		</div>
	);
}
