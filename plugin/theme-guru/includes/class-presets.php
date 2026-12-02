<?php
/**
 * Curated presets (palettes, font pairings, font catalogue).
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the JSON preset files once per request.
 */
class Presets {

	/**
	 * Cache.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Read a preset file.
	 *
	 * @param string $name File name without extension.
	 * @return array
	 */
	private static function load( $name ) {
		if ( ! isset( self::$cache[ $name ] ) ) {
			$path                 = THEME_GURU_DIR . 'presets/' . $name . '.json';
			$data                 = file_exists( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			self::$cache[ $name ] = is_array( $data ) ? $data : array();
		}
		return self::$cache[ $name ];
	}

	/**
	 * Colour palettes.
	 *
	 * @return array
	 */
	public static function palettes() {
		return self::load( 'palettes' );
	}

	/**
	 * Font pairings.
	 *
	 * @return array
	 */
	public static function pairings() {
		return self::load( 'font-pairings' );
	}

	/**
	 * Font catalogue keyed by slug (name, fontFamily, fontFace).
	 *
	 * @return array
	 */
	public static function fonts() {
		$fonts           = self::load( 'fonts' );
		$fonts['system'] = array(
			'name'       => __( 'Device fonts', 'theme-guru' ),
			'fontFamily' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
			'fontFace'   => array(),
		);
		return $fonts;
	}

	/**
	 * Find a pairing by id.
	 *
	 * @param string $id Pairing id.
	 * @return array|null
	 */
	public static function pairing( $id ) {
		foreach ( self::pairings() as $pairing ) {
			if ( $pairing['id'] === $id ) {
				return $pairing;
			}
		}
		return null;
	}

	/**
	 * IDs of a preset list.
	 *
	 * @param array $items Presets with an `id`.
	 * @return string[]
	 */
	public static function ids( array $items ) {
		return array_values( array_map( static fn( $item ) => $item['id'], $items ) );
	}
}
