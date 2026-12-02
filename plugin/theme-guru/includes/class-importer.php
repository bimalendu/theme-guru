<?php
/**
 * Import design settings exported from another site.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Importer.
 */
class Importer {

	const MAX_BYTES = 102400;

	/**
	 * Validate an export file's contents.
	 *
	 * @param string|array $data JSON string or decoded array.
	 * @return array|\WP_Error Sanitised settings.
	 */
	public static function parse( $data ) {
		if ( is_string( $data ) ) {
			if ( strlen( $data ) > self::MAX_BYTES ) {
				return new \WP_Error( 'theme_guru_too_big', __( 'That file is too big to be a Theme Guru design file.', 'theme-guru' ), array( 'status' => 400 ) );
			}
			$data = json_decode( $data, true );
		}
		if ( ! is_array( $data ) || ( $data['plugin'] ?? '' ) !== 'theme-guru' || ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			return new \WP_Error( 'theme_guru_bad_file', __( 'This does not look like a Theme Guru design file. Please choose the .json file you downloaded from Theme Guru.', 'theme-guru' ), array( 'status' => 400 ) );
		}
		return Settings::sanitize( $data['settings'] );
	}

	/**
	 * Import and publish (a snapshot of the current design is taken first).
	 *
	 * @param string|array $data JSON.
	 * @return array|\WP_Error New settings.
	 */
	public static function import( $data ) {
		$settings = self::parse( $data );
		if ( is_wp_error( $settings ) ) {
			return $settings;
		}
		Snapshots::create( __( 'Before importing a design file', 'theme-guru' ) );
		return Settings::update( $settings );
	}
}
