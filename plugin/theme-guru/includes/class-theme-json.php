<?php
/**
 * Turns design settings into theme.json data and feeds it into the theme layer.
 *
 * Using the *theme* layer (not the user layer) means anything the user later
 * changes in the Site Editor still wins, and nothing is written to disk.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme.json bridge.
 */
class Theme_Json {

	/**
	 * Base spacing presets: slug => [min rem, preferred vw, max rem]. vw = 0 means a fixed size.
	 */
	const SPACING = array(
		'10' => array( 0.5, 0, 0.5 ),
		'20' => array( 0.75, 0, 0.75 ),
		'30' => array( 1.25, 0, 1.25 ),
		'40' => array( 1.5, 3, 2 ),
		'50' => array( 2, 5, 3.25 ),
		'60' => array( 3, 7, 5 ),
		'70' => array( 4, 10, 7.5 ),
	);

	const SPACING_FACTOR = array(
		'compact'     => 0.7,
		'comfortable' => 1,
		'airy'        => 1.35,
	);

	/**
	 * Font sizes: slug => [name, min rem, max rem].
	 */
	const FONT_SIZES = array(
		'small'     => array( 'Small', 0.875, 0.95 ),
		'medium'    => array( 'Medium', 1, 1.125 ),
		'large'     => array( 'Large', 1.2, 1.5 ),
		'x-large'   => array( 'Extra large', 1.6, 2.25 ),
		'xx-large'  => array( 'Huge', 2.1, 3.25 ),
		'xxx-large' => array( 'Gigantic', 2.5, 4.5 ),
	);

	const FONT_FACTOR = array(
		'small'  => 0.92,
		'medium' => 1,
		'large'  => 1.1,
	);

	const RADIUS = array(
		'sharp' => array( '0px', '0px', '0px', '0px' ),
		'soft'  => array( '4px', '10px', '18px', '8px' ),
		'round' => array( '8px', '20px', '32px', '14px' ),
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'wp_theme_json_data_theme', array( __CLASS__, 'filter_theme_json' ) );
	}

	/**
	 * Is a Guru Base theme (or a child of it) active?
	 *
	 * @return bool
	 */
	public static function applies() {
		return THEME_GURU_THEME_SLUG === get_template();
	}

	/**
	 * Filter callback.
	 *
	 * @param \WP_Theme_JSON_Data $theme_json Theme layer data.
	 * @return \WP_Theme_JSON_Data
	 */
	public static function filter_theme_json( $theme_json ) {
		if ( ! self::applies() ) {
			return $theme_json;
		}
		return $theme_json->update_with( self::build( Settings::get() ) );
	}

	/**
	 * Round to 3 decimals and format as CSS number.
	 *
	 * @param float $n Number.
	 * @return string
	 */
	private static function num( $n ) {
		return rtrim( rtrim( number_format( $n, 3, '.', '' ), '0' ), '.' );
	}

	/**
	 * The font-family preset list for a pairing.
	 *
	 * @param string $pairing_id Pairing id.
	 * @return array
	 */
	public static function font_families( $pairing_id ) {
		$fonts   = Presets::fonts();
		$pairing = Presets::pairing( $pairing_id ) ?? Presets::pairing( 'modern' );
		$heading = $fonts[ $pairing['heading'] ] ?? $fonts['system'];
		$body    = $fonts[ $pairing['body'] ] ?? $fonts['system'];

		$heading_entry = array(
			'slug'       => 'heading',
			'name'       => __( 'Headings', 'theme-guru' ),
			'fontFamily' => $heading['fontFamily'],
		);
		// Only declare each font file once.
		if ( $pairing['heading'] !== $pairing['body'] && ! empty( $heading['fontFace'] ) ) {
			$heading_entry['fontFace'] = $heading['fontFace'];
		}
		$body_entry = array(
			'slug'       => 'body',
			'name'       => __( 'Body text', 'theme-guru' ),
			'fontFamily' => $body['fontFamily'],
		);
		if ( ! empty( $body['fontFace'] ) ) {
			$body_entry['fontFace'] = $body['fontFace'];
		}

		return array(
			$heading_entry,
			$body_entry,
			array(
				'slug'       => 'system',
				'name'       => __( 'System', 'theme-guru' ),
				'fontFamily' => $fonts['system']['fontFamily'],
			),
			array(
				'slug'       => 'monospace',
				'name'       => __( 'Monospace', 'theme-guru' ),
				'fontFamily' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace',
			),
		);
	}

	/**
	 * Build the theme.json fragment for some settings.
	 *
	 * @param array $settings Sanitised settings.
	 * @return array
	 */
	public static function build( array $settings ) {
		$palette = array();
		$names   = array(
			'background' => __( 'Background', 'theme-guru' ),
			'foreground' => __( 'Text', 'theme-guru' ),
			'primary'    => __( 'Main colour', 'theme-guru' ),
			'on-primary' => __( 'Text on main colour', 'theme-guru' ),
			'accent'     => __( 'Accent', 'theme-guru' ),
			'surface'    => __( 'Soft background', 'theme-guru' ),
			'border'     => __( 'Lines and borders', 'theme-guru' ),
			'muted'      => __( 'Quiet text', 'theme-guru' ),
		);
		foreach ( Color::derive_palette( $settings['colors'] ) as $slug => $hex ) {
			$palette[] = array(
				'slug'  => $slug,
				'name'  => $names[ $slug ],
				'color' => $hex,
			);
		}

		$font_factor = self::FONT_FACTOR[ $settings['fonts']['size'] ] ?? 1;
		$font_sizes  = array();
		foreach ( self::FONT_SIZES as $slug => list( $name, $min, $max ) ) {
			$font_sizes[] = array(
				'slug'  => $slug,
				'name'  => $name,
				'size'  => self::num( $max * $font_factor ) . 'rem',
				'fluid' => array(
					'min' => self::num( $min * $font_factor ) . 'rem',
					'max' => self::num( $max * $font_factor ) . 'rem',
				),
			);
		}

		$space_factor = self::SPACING_FACTOR[ $settings['layout']['spacing'] ] ?? 1;
		$spacing      = array();
		$space_names  = array( 'Tiny', 'Small', 'Medium', 'Large', 'Extra large', 'Huge', 'Gigantic' );
		$i            = 0;
		foreach ( self::SPACING as $slug => list( $min, $vw, $max ) ) {
			$size      = $vw
				? sprintf( 'clamp(%srem, %svw, %srem)', self::num( $min * $space_factor ), self::num( $vw * $space_factor ), self::num( $max * $space_factor ) )
				: self::num( $min * $space_factor ) . 'rem';
			$spacing[] = array(
				'slug' => (string) $slug,
				'name' => $space_names[ $i++ ],
				'size' => $size,
			);
		}

		list( $r_small, $r_medium, $r_large, $r_button ) = self::RADIUS[ $settings['layout']['roundness'] ] ?? self::RADIUS['soft'];
		if ( 'pill' === $settings['layout']['buttons'] ) {
			$r_button = '999px';
		}

		$data = array(
			'version'  => 3,
			'settings' => array(
				'layout'     => array(
					'contentSize' => $settings['layout']['content_width'] . 'px',
					'wideSize'    => $settings['layout']['wide_width'] . 'px',
				),
				'color'      => array( 'palette' => $palette ),
				'typography' => array(
					'fontFamilies' => self::font_families( $settings['fonts']['pairing'] ),
					'fontSizes'    => $font_sizes,
				),
				'spacing'    => array( 'spacingSizes' => $spacing ),
				'custom'     => array(
					'radius' => array(
						'small'  => $r_small,
						'medium' => $r_medium,
						'large'  => $r_large,
						'button' => $r_button,
					),
				),
			),
		);

		if ( 'outline' === $settings['layout']['buttons'] ) {
			$data['styles']['elements']['button'] = array(
				'color'  => array(
					'background' => 'transparent',
					'text'       => 'var:preset|color|primary',
				),
				'border' => array( 'color' => 'var:preset|color|primary' ),
				':hover' => array(
					'color'  => array(
						'background' => 'var:preset|color|primary',
						'text'       => 'var:preset|color|on-primary',
					),
					'border' => array( 'color' => 'var:preset|color|primary' ),
				),
			);
		}

		/**
		 * Filter the theme.json fragment Theme Guru applies.
		 *
		 * @param array $data     theme.json fragment.
		 * @param array $settings Design settings.
		 */
		return apply_filters( 'theme_guru_theme_json', $data, $settings );
	}
}
