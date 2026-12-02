<?php
/**
 * Guru Base theme functions.
 *
 * Deliberately small: all design decisions live in theme.json so they can be
 * changed from the Site Editor or the Theme Guru plugin without code.
 *
 * @package guru-base
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme setup.
 */
function guru_base_setup() {
	add_editor_style( 'style.css' );
	load_theme_textdomain( 'guru-base', get_template_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'guru_base_setup' );

/**
 * Front-end stylesheet.
 */
function guru_base_enqueue_styles() {
	wp_enqueue_style(
		'guru-base-style',
		get_template_directory_uri() . '/style.css',
		array(),
		wp_get_theme( get_template() )->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'guru_base_enqueue_styles' );

/**
 * Block styles and the pattern category.
 */
function guru_base_register_extras() {
	register_block_style(
		'core/group',
		array(
			'name'  => 'guru-card',
			'label' => __( 'Card', 'guru-base' ),
		)
	);
	register_block_style(
		'core/column',
		array(
			'name'  => 'guru-card',
			'label' => __( 'Card', 'guru-base' ),
		)
	);
	register_block_pattern_category(
		'guru-base',
		array( 'label' => __( 'Guru Base', 'guru-base' ) )
	);
}
add_action( 'init', 'guru_base_register_extras' );

/**
 * Which header/footer layout to show.
 *
 * The Theme Guru plugin hooks `guru_base_header_variant` / `guru_base_footer_variant`
 * to change these; without the plugin the defaults below are used.
 *
 * @param string $area Either 'header' or 'footer'.
 * @return string Variant slug that has a matching patterns/{area}-{variant}.php file.
 */
function guru_base_part_variant( $area ) {
	$defaults = array(
		'header' => 'classic',
		'footer' => 'simple',
	);
	if ( ! isset( $defaults[ $area ] ) ) {
		return '';
	}
	$variant = (string) apply_filters( "guru_base_{$area}_variant", $defaults[ $area ] );
	$variant = sanitize_key( $variant );
	if ( ! file_exists( get_template_directory() . "/patterns/{$area}-{$variant}.php" ) ) {
		$variant = $defaults[ $area ];
	}
	return $variant;
}

/**
 * Business details shown in headers and footers (contact info, social links,
 * header button, footer call-to-action). Empty by default; the Theme Guru
 * plugin (or an exported theme's inc/baked-settings.php) fills them in.
 *
 * @return array
 */
function guru_base_site_details() {
	$details = apply_filters(
		'guru_base_site_details',
		array(
			'email'         => '',
			'phone'         => '',
			'address'       => '',
			'footer_note'   => '',
			'social'        => array(),
			'header_button' => array(
				'label' => '',
				'url'   => '',
			),
			'cta'           => array(
				'heading' => __( 'Ready to get started?', 'guru-base' ),
				'text'    => __( 'We would love to hear from you. Get in touch today.', 'guru-base' ),
				'label'   => __( 'Contact us', 'guru-base' ),
				'url'     => home_url( '/contact/' ),
			),
		)
	);
	return is_array( $details ) ? $details : array();
}

/**
 * Block markup for a single button (or '' when no label/URL).
 *
 * @param string $label     Button text.
 * @param string $url       Link.
 * @param bool   $outline   Use the outline style.
 * @param string $justify   Flex justification for the wrapper.
 * @return string
 */
function guru_base_button_markup( $label, $url, $outline = false, $justify = '' ) {
	if ( '' === trim( (string) $label ) || '' === trim( (string) $url ) ) {
		return '';
	}
	$wrapper_attrs = $justify ? array(
		'layout' => array(
			'type'           => 'flex',
			'justifyContent' => $justify,
		),
	) : array();
	$button_attrs  = $outline ? array( 'className' => 'is-style-outline' ) : array();
	$wrapper_open  = $wrapper_attrs ? '<!-- wp:buttons ' . serialize_block_attributes( $wrapper_attrs ) . ' -->' : '<!-- wp:buttons -->';
	$button_open   = $button_attrs ? '<!-- wp:button ' . serialize_block_attributes( $button_attrs ) . ' -->' : '<!-- wp:button -->';
	$button_class  = $outline ? 'wp-block-button is-style-outline' : 'wp-block-button';

	return $wrapper_open . "\n" .
		'<div class="wp-block-buttons">' . $button_open . "\n" .
		'<div class="' . $button_class . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></div>' . "\n" .
		'<!-- /wp:button --></div>' . "\n" .
		'<!-- /wp:buttons -->';
}

/**
 * Block markup for the social icons (or '' when none are set).
 *
 * @param string $justify Flex justification.
 * @return string
 */
function guru_base_social_markup( $justify = 'left' ) {
	$details  = guru_base_site_details();
	$services = array( 'facebook', 'instagram', 'x', 'linkedin', 'youtube', 'tiktok', 'pinterest', 'whatsapp' );
	$links    = '';
	foreach ( $services as $service ) {
		$url = isset( $details['social'][ $service ] ) ? trim( (string) $details['social'][ $service ] ) : '';
		if ( '' === $url ) {
			continue;
		}
		$links .= '<!-- wp:social-link ' . serialize_block_attributes(
			array(
				'url'     => esc_url_raw( $url ),
				'service' => $service,
			)
		) . ' /-->';
	}
	if ( '' === $links ) {
		return '';
	}
	$attrs = array(
		'className' => 'is-style-logos-only',
		'layout'    => array(
			'type'           => 'flex',
			'justifyContent' => $justify,
		),
	);
	return '<!-- wp:social-links ' . serialize_block_attributes( $attrs ) . ' -->' . "\n" .
		'<ul class="wp-block-social-links is-style-logos-only">' . $links . '</ul>' . "\n" .
		'<!-- /wp:social-links -->';
}

/**
 * Block markup for the contact details paragraph(s) (or '').
 *
 * @param string $align Text alignment ('' or 'center').
 * @return string
 */
function guru_base_contact_markup( $align = '' ) {
	$details = guru_base_site_details();
	$lines   = array();
	if ( ! empty( $details['address'] ) ) {
		$lines[] = nl2br( esc_html( $details['address'] ), false );
	}
	if ( ! empty( $details['phone'] ) ) {
		$tel     = preg_replace( '/[^0-9+]/', '', $details['phone'] );
		$lines[] = '<a href="tel:' . esc_attr( $tel ) . '">' . esc_html( $details['phone'] ) . '</a>';
	}
	if ( ! empty( $details['email'] ) && is_email( $details['email'] ) ) {
		$lines[] = '<a href="mailto:' . esc_attr( antispambot( $details['email'] ) ) . '">' . esc_html( antispambot( $details['email'] ) ) . '</a>';
	}
	if ( ! $lines ) {
		return '';
	}
	$attrs = $align ? ' ' . serialize_block_attributes( array( 'align' => $align ) ) : '';
	$class = $align ? ' class="has-text-align-' . esc_attr( $align ) . '"' : '';
	return '<!-- wp:paragraph' . $attrs . ' -->' . "\n" . '<p' . $class . '>' . implode( '<br>', $lines ) . '</p>' . "\n" . '<!-- /wp:paragraph -->';
}

// Settings baked in by the Theme Guru exporter (only present in exported themes).
if ( file_exists( get_template_directory() . '/inc/baked-settings.php' ) ) {
	require_once get_template_directory() . '/inc/baked-settings.php';
}
