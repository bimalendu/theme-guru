<?php
/**
 * Connects header/footer settings to the Guru Base theme hooks.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Header & footer.
 */
class Header_Footer {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'guru_base_header_variant', array( __CLASS__, 'header_variant' ) );
		add_filter( 'guru_base_footer_variant', array( __CLASS__, 'footer_variant' ) );
		add_filter( 'guru_base_site_details', array( __CLASS__, 'site_details' ) );
		add_filter( 'render_block_core/template-part', array( __CLASS__, 'sticky_header' ), 10, 2 );
	}

	/**
	 * Chosen header layout.
	 *
	 * @return string
	 */
	public static function header_variant() {
		return Settings::get()['header']['variant'];
	}

	/**
	 * Chosen footer layout.
	 *
	 * @return string
	 */
	public static function footer_variant() {
		return Settings::get()['footer']['variant'];
	}

	/**
	 * Business details, mapped from settings to the theme's format.
	 *
	 * @param array  $details  Theme defaults.
	 * @param ?array $settings Settings to map (defaults to the current ones).
	 * @return array
	 */
	public static function site_details( $details, $settings = null ) {
		$s       = $settings ?? Settings::get();
		$details = is_array( $details ) ? $details : array();

		$details['email']         = $s['contact']['email'];
		$details['phone']         = $s['contact']['phone'];
		$details['address']       = $s['contact']['address'];
		$details['footer_note']   = $s['footer']['note'];
		$details['social']        = array_filter( $s['social'] );
		$details['header_button'] = array(
			'label' => $s['header']['button_label'],
			'url'   => $s['header']['button_url'],
		);

		// Only override the call-to-action pieces the user filled in.
		$cta = isset( $details['cta'] ) && is_array( $details['cta'] ) ? $details['cta'] : array();
		foreach ( array(
			'heading' => 'cta_heading',
			'text'    => 'cta_text',
			'label'   => 'cta_label',
			'url'     => 'cta_url',
		) as $key => $setting ) {
			if ( '' !== $s['footer'][ $setting ] ) {
				$cta[ $key ] = $s['footer'][ $setting ];
			}
		}
		$details['cta'] = $cta;

		return $details;
	}

	/**
	 * Add the sticky class to the header template part.
	 *
	 * @param string $content Rendered block.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public static function sticky_header( $content, $block ) {
		if ( ! Theme_Json::applies() || empty( Settings::get()['header']['sticky'] ) ) {
			return $content;
		}
		$attrs = $block['attrs'] ?? array();
		if ( 'header' !== ( $attrs['slug'] ?? '' ) && 'header' !== ( $attrs['area'] ?? '' ) ) {
			return $content;
		}
		$tags = new \WP_HTML_Tag_Processor( $content );
		if ( $tags->next_tag() ) {
			$tags->add_class( 'guru-sticky-header' );
			return $tags->get_updated_html();
		}
		return $content;
	}
}
