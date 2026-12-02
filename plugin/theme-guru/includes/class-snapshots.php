<?php
/**
 * Snapshots: saved copies of the design so any change can be undone.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Snapshot store (private custom post type).
 */
class Snapshots {

	const POST_TYPE  = 'theme_guru_snapshot';
	const MAX        = 20;
	const META_KIND  = '_theme_guru_kind';
	const META_STYLE = '_theme_guru_global_styles';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the post type. Not public, not shown in the admin menus.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'           => __( 'Design snapshots', 'theme-guru' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array(
					'create_posts' => 'edit_theme_options',
				),
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * Save a snapshot.
	 *
	 * @param string     $label    Human label.
	 * @param string     $kind     auto|manual.
	 * @param array|null $settings Settings (defaults to the published ones).
	 * @return int|\WP_Error Post ID.
	 */
	public static function create( $label, $kind = 'auto', $settings = null ) {
		$settings = $settings ?? Settings::get_saved();
		$post_id  = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => self::POST_TYPE,
					'post_status'  => 'publish',
					'post_title'   => sanitize_text_field( $label ),
					'post_content' => wp_json_encode( $settings ),
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		update_post_meta( $post_id, self::META_KIND, 'manual' === $kind ? 'manual' : 'auto' );

		// Keep a copy of any Site Editor style changes so restoring is complete.
		$styles = Overrides::user_styles();
		if ( Overrides::has_custom_styles() ) {
			update_post_meta( $post_id, self::META_STYLE, wp_slash( wp_json_encode( $styles ) ) );
		}

		self::prune();
		return $post_id;
	}

	/**
	 * All snapshots, newest first.
	 *
	 * @return array[]
	 */
	public static function all() {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => self::MAX + 10,
				'orderby'        => array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				),
			)
		);
		return array_map( array( __CLASS__, 'to_array' ), $posts );
	}

	/**
	 * Snapshot as plain data.
	 *
	 * @param \WP_Post $post Post.
	 * @return array
	 */
	public static function to_array( $post ) {
		$settings = json_decode( $post->post_content, true );
		return array(
			'id'       => $post->ID,
			'label'    => $post->post_title,
			'kind'     => get_post_meta( $post->ID, self::META_KIND, true ) ? get_post_meta( $post->ID, self::META_KIND, true ) : 'auto',
			'date'     => get_post_time( 'c', true, $post ),
			'settings' => Settings::sanitize( is_array( $settings ) ? $settings : array() ),
		);
	}

	/**
	 * Get one snapshot post.
	 *
	 * @param int $id Post ID.
	 * @return \WP_Post|null
	 */
	private static function find( $id ) {
		$post = get_post( (int) $id );
		return ( $post && self::POST_TYPE === $post->post_type ) ? $post : null;
	}

	/**
	 * Restore a snapshot (after taking a safety snapshot of the current design).
	 *
	 * @param int $id Snapshot ID.
	 * @return array|\WP_Error Restored settings.
	 */
	public static function restore( $id ) {
		$post = self::find( $id );
		if ( ! $post ) {
			return new \WP_Error( 'theme_guru_not_found', __( 'That saved version no longer exists.', 'theme-guru' ), array( 'status' => 404 ) );
		}
		$data = self::to_array( $post );

		/* translators: %s: snapshot name */
		self::create( sprintf( __( 'Before restoring "%s"', 'theme-guru' ), $data['label'] ), 'auto' );

		$settings = Settings::update( $data['settings'] );

		$styles = get_post_meta( $post->ID, self::META_STYLE, true );
		if ( $styles ) {
			$post_id = \WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
			if ( $post_id ) {
				wp_update_post(
					array(
						'ID'           => $post_id,
						'post_content' => wp_slash( $styles ),
					)
				);
				Settings::flush_caches();
			}
		}
		return $settings;
	}

	/**
	 * Delete a snapshot.
	 *
	 * @param int $id Snapshot ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		$post = self::find( $id );
		return $post ? (bool) wp_delete_post( $post->ID, true ) : false;
	}

	/**
	 * Keep only the newest MAX snapshots.
	 */
	public static function prune() {
		$old = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'offset'         => self::MAX,
				'fields'         => 'ids',
				'orderby'        => array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				),
			)
		);
		foreach ( $old as $id ) {
			wp_delete_post( $id, true );
		}
	}
}
