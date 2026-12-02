<?php
/**
 * Detects (and can undo) Site Editor changes that would hide Theme Guru's design.
 *
 * Site Editor edits sit on top of Theme Guru's settings. That's intentional, but a
 * non-technical user needs to be told why "my colour change doesn't show".
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site Editor overrides.
 */
class Overrides {

	const TARGETS = array( 'header', 'footer', 'styles' );

	/**
	 * Which areas the user customised in the Site Editor.
	 *
	 * @return array{header: bool, footer: bool, styles: bool}
	 */
	public static function status() {
		return array(
			'header' => null !== self::custom_part( 'header' ),
			'footer' => null !== self::custom_part( 'footer' ),
			'styles' => self::has_custom_styles(),
		);
	}

	/**
	 * The customised template part post, if any.
	 *
	 * @param string $slug Part slug.
	 * @return \WP_Block_Template|null
	 */
	public static function custom_part( $slug ) {
		$part = get_block_template( get_stylesheet() . '//' . $slug, 'wp_template_part' );
		return ( $part && 'custom' === $part->source && ! empty( $part->wp_id ) ) ? $part : null;
	}

	/**
	 * User-layer global styles as an array.
	 *
	 * @return array
	 */
	public static function user_styles() {
		if ( ! class_exists( '\WP_Theme_JSON_Resolver' ) ) {
			return array();
		}
		$data = \WP_Theme_JSON_Resolver::get_user_data()->get_raw_data();
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Did the user change colours / fonts / layout in the Site Editor's Styles panel?
	 *
	 * @return bool
	 */
	public static function has_custom_styles() {
		$data = self::user_styles();
		unset( $data['version'], $data['isGlobalStylesUserThemeJSON'] );
		return ! empty( array_filter( $data ) );
	}

	/**
	 * Undo the Site Editor customisation of one area.
	 * Template parts go to the trash (recoverable for 30 days).
	 *
	 * @param string $target header|footer|styles.
	 * @return true|\WP_Error
	 */
	public static function reset( $target ) {
		if ( ! in_array( $target, self::TARGETS, true ) ) {
			return new \WP_Error( 'theme_guru_bad_target', __( 'Unknown area.', 'theme-guru' ), array( 'status' => 400 ) );
		}

		if ( 'styles' === $target ) {
			$post_id = \WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
			if ( $post_id ) {
				$result = wp_update_post(
					wp_slash(
						array(
							'ID'           => $post_id,
							'post_content' => wp_json_encode(
								array(
									'version' => 3,
									'isGlobalStylesUserThemeJSON' => true,
								)
							),
						)
					),
					true
				);
				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}
			Settings::flush_caches();
			return true;
		}

		$part = self::custom_part( $target );
		if ( $part ) {
			wp_trash_post( $part->wp_id );
		}
		return true;
	}
}
