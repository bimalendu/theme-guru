<?php
/**
 * Design settings: schema, defaults, validation and storage.
 *
 * Every value the user can change is described once in schema(); defaults and
 * sanitisation are both derived from it, so nothing un-validated is ever stored.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings store.
 */
class Settings {

	const OPTION       = 'theme_guru_settings';
	const SETUP_OPTION = 'theme_guru_setup_complete';
	const VERSION      = 1;

	const SOCIAL = array( 'facebook', 'instagram', 'x', 'linkedin', 'youtube', 'tiktok', 'pinterest', 'whatsapp' );

	/**
	 * Schema. Leaves are arrays with a `type` key.
	 *
	 * @return array
	 */
	public static function schema() {
		$social = array();
		foreach ( self::SOCIAL as $service ) {
			$social[ $service ] = array(
				'type'    => 'url',
				'default' => '',
			);
		}

		return array(
			'palette' => array(
				'type'    => 'key',
				'default' => 'ocean',
			),
			'colors'  => array(
				'background' => array(
					'type'    => 'color',
					'default' => '#ffffff',
				),
				'foreground' => array(
					'type'    => 'color',
					'default' => '#0f172a',
				),
				'primary'    => array(
					'type'    => 'color',
					'default' => '#1d4ed8',
				),
				'accent'     => array(
					'type'    => 'color',
					'default' => '#0ea5e9',
				),
			),
			'fonts'   => array(
				'pairing' => array(
					'type'    => 'enum',
					'options' => Presets::ids( Presets::pairings() ),
					'default' => 'modern',
				),
				'size'    => array(
					'type'    => 'enum',
					'options' => array( 'small', 'medium', 'large' ),
					'default' => 'medium',
				),
			),
			'layout'  => array(
				'content_width' => array(
					'type'    => 'int',
					'min'     => 560,
					'max'     => 1000,
					'default' => 720,
				),
				'wide_width'    => array(
					'type'    => 'int',
					'min'     => 900,
					'max'     => 1600,
					'default' => 1200,
				),
				'roundness'     => array(
					'type'    => 'enum',
					'options' => array( 'sharp', 'soft', 'round' ),
					'default' => 'soft',
				),
				'spacing'       => array(
					'type'    => 'enum',
					'options' => array( 'compact', 'comfortable', 'airy' ),
					'default' => 'comfortable',
				),
				'buttons'       => array(
					'type'    => 'enum',
					'options' => array( 'filled', 'outline', 'pill' ),
					'default' => 'filled',
				),
			),
			'header'  => array(
				'variant'      => array(
					'type'    => 'enum',
					'options' => array( 'classic', 'centered', 'banner', 'minimal' ),
					'default' => 'classic',
				),
				'sticky'       => array(
					'type'    => 'bool',
					'default' => false,
				),
				'button_label' => array(
					'type'    => 'text',
					'default' => '',
				),
				'button_url'   => array(
					'type'    => 'url',
					'default' => '',
				),
			),
			'footer'  => array(
				'variant'     => array(
					'type'    => 'enum',
					'options' => array( 'simple', 'columns', 'cta' ),
					'default' => 'simple',
				),
				'note'        => array(
					'type'    => 'text',
					'default' => '',
				),
				'cta_heading' => array(
					'type'    => 'text',
					'default' => '',
				),
				'cta_text'    => array(
					'type'    => 'text',
					'default' => '',
				),
				'cta_label'   => array(
					'type'    => 'text',
					'default' => '',
				),
				'cta_url'     => array(
					'type'    => 'url',
					'default' => '',
				),
			),
			'contact' => array(
				'email'   => array(
					'type'    => 'email',
					'default' => '',
				),
				'phone'   => array(
					'type'    => 'text',
					'default' => '',
				),
				'address' => array(
					'type'    => 'textarea',
					'default' => '',
				),
			),
			'social'  => $social,
		);
	}

	/**
	 * Is this schema node a leaf?
	 *
	 * @param array $node Node.
	 * @return bool
	 */
	private static function is_leaf( array $node ) {
		return isset( $node['type'] ) && is_string( $node['type'] );
	}

	/**
	 * Default settings.
	 *
	 * @param array|null $schema Sub-schema (internal).
	 * @return array
	 */
	public static function defaults( $schema = null ) {
		$schema = $schema ?? self::schema();
		$out    = array();
		foreach ( $schema as $key => $node ) {
			$out[ $key ] = self::is_leaf( $node ) ? $node['default'] : self::defaults( $node );
		}
		return $out;
	}

	/**
	 * Validate input against the schema. Missing or invalid values fall back to
	 * $base (or the defaults). Unknown keys are dropped.
	 *
	 * @param mixed      $input  Raw input.
	 * @param array|null $base   Values to fall back to.
	 * @param array|null $schema Sub-schema (internal).
	 * @return array
	 */
	public static function sanitize( $input, $base = null, $schema = null ) {
		$schema = $schema ?? self::schema();
		$base   = is_array( $base ) ? $base : self::defaults( $schema );
		$input  = is_array( $input ) ? $input : array();
		$out    = array();

		foreach ( $schema as $key => $node ) {
			$fallback = $base[ $key ] ?? ( self::is_leaf( $node ) ? $node['default'] : self::defaults( $node ) );
			if ( ! self::is_leaf( $node ) ) {
				$out[ $key ] = self::sanitize( $input[ $key ] ?? array(), $fallback, $node );
				continue;
			}
			$out[ $key ] = array_key_exists( $key, $input ) ? self::sanitize_leaf( $input[ $key ], $node, $fallback ) : $fallback;
		}

		// Cross-field rule: the wide width is never narrower than the content width.
		if ( isset( $out['layout']['content_width'], $out['layout']['wide_width'] ) && $out['layout']['wide_width'] < $out['layout']['content_width'] ) {
			$out['layout']['wide_width'] = $out['layout']['content_width'];
		}

		return $out;
	}

	/**
	 * Sanitise a single value.
	 *
	 * @param mixed $value    Raw value.
	 * @param array $node     Schema leaf.
	 * @param mixed $fallback Value when invalid.
	 * @return mixed
	 */
	private static function sanitize_leaf( $value, array $node, $fallback ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return $fallback;
		}
		switch ( $node['type'] ) {
			case 'color':
				return Color::normalize( $value ) ?? $fallback;
			case 'enum':
				return in_array( $value, $node['options'], true ) ? $value : $fallback;
			case 'key':
				$key = sanitize_key( (string) $value );
				return '' !== $key ? $key : $fallback;
			case 'int':
				if ( ! is_numeric( $value ) ) {
					return $fallback;
				}
				return max( $node['min'], min( $node['max'], (int) round( (float) $value ) ) );
			case 'bool':
				return rest_sanitize_boolean( $value );
			case 'text':
				return mb_substr( sanitize_text_field( (string) $value ), 0, 200 );
			case 'textarea':
				return mb_substr( sanitize_textarea_field( (string) $value ), 0, 500 );
			case 'email':
				$email = sanitize_email( (string) $value );
				return ( '' === $email || is_email( $email ) ) ? $email : $fallback;
			case 'url':
				$value = trim( (string) $value );
				if ( '' === $value ) {
					return '';
				}
				// Allow site-relative links like /contact/.
				if ( '/' === $value[0] && ( ! isset( $value[1] ) || '/' !== $value[1] ) ) {
					return esc_url_raw( home_url( $value ) );
				}
				if ( ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $value ) ) {
					$value = 'https://' . $value;
				}
				$clean = esc_url_raw( $value, array( 'http', 'https', 'mailto', 'tel' ) );
				return '' !== $clean ? $clean : $fallback;
		}
		return $fallback;
	}

	/**
	 * Saved (published) settings.
	 *
	 * @return array
	 */
	public static function get_saved() {
		$stored = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Settings in effect for this request (the user's draft while previewing).
	 *
	 * @return array
	 */
	public static function get() {
		if ( Preview::is_active() ) {
			$draft = Preview::get_draft();
			if ( is_array( $draft ) ) {
				return self::sanitize( $draft );
			}
		}
		return self::get_saved();
	}

	/**
	 * Publish settings.
	 *
	 * @param array $settings New settings (sanitised here).
	 * @return array The stored settings.
	 */
	public static function update( array $settings ) {
		$clean = self::sanitize( $settings, self::get_saved() );
		update_option( self::OPTION, $clean, true );
		self::flush_caches();
		/**
		 * Fires after Theme Guru design settings are published.
		 *
		 * @param array $clean New settings.
		 */
		do_action( 'theme_guru_settings_updated', $clean );
		return $clean;
	}

	/**
	 * Put everything back to defaults.
	 *
	 * @return array
	 */
	public static function reset() {
		delete_option( self::OPTION );
		self::flush_caches();
		return self::get_saved();
	}

	/**
	 * Has the user finished (or skipped) the first-run wizard?
	 *
	 * @return bool
	 */
	public static function is_setup_complete() {
		return (bool) get_option( self::SETUP_OPTION, false );
	}

	/**
	 * Mark the wizard as finished (or not).
	 *
	 * @param bool $complete Complete flag.
	 */
	public static function set_setup_complete( $complete ) {
		update_option( self::SETUP_OPTION, (bool) $complete, false );
	}

	/**
	 * Clear core caches that hold merged theme.json data.
	 */
	public static function flush_caches() {
		if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
			wp_clean_theme_json_cache();
		}
		if ( class_exists( '\WP_Theme_JSON_Resolver' ) ) {
			\WP_Theme_JSON_Resolver::clean_cached_data();
		}
	}
}
