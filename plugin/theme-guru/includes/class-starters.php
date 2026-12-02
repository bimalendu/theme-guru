<?php
/**
 * Starter sites: one-click design + sample pages + menu.
 *
 * A starter is a JSON file (starters/{id}/starter.json):
 * {
 *   "id", "name", "description",
 *   "settings": { partial design settings },
 *   "pages": [ { "slug", "title", "template"?, "front"?: true, "blog"?: true,
 *                "sections": [ { "pattern": "guru-base/hero-split", "replace": { "Old": "New" } } ] } ],
 *   "menu": [ "page-slug", ... ]
 * }
 *
 * Pattern sections are expanded into real, editable blocks at import time, so
 * imported pages are ordinary pages the user edits like any other.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starter importer.
 */
class Starters {

	const META        = '_theme_guru_starter';
	const MEDIA_CACHE = 'theme_guru_starter_media';

	/**
	 * All starters (full definitions), keyed by id.
	 *
	 * @return array
	 */
	public static function all() {
		$out = array();
		foreach ( (array) glob( THEME_GURU_DIR . 'starters/*/starter.json' ) as $file ) {
			$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( is_array( $data ) && ! empty( $data['id'] ) ) {
				$out[ $data['id'] ] = $data;
			}
		}
		uasort( $out, static fn( $a, $b ) => ( $a['order'] ?? 99 ) <=> ( $b['order'] ?? 99 ) );
		return $out;
	}

	/**
	 * Summaries for the wizard.
	 *
	 * @return array[]
	 */
	public static function summaries() {
		$out = array();
		foreach ( self::all() as $id => $starter ) {
			$settings = Settings::sanitize( $starter['settings'] ?? array() );
			$out[]    = array(
				'id'          => $id,
				'name'        => $starter['name'],
				'description' => $starter['description'] ?? '',
				'pages'       => array_map( static fn( $p ) => $p['title'], $starter['pages'] ?? array() ),
				'settings'    => $settings,
				'palette'     => Color::derive_palette( $settings['colors'] ),
			);
		}
		return $out;
	}

	/**
	 * Import a starter's pages and menu.
	 *
	 * Existing pages are never changed: if a page with the same address exists,
	 * it is reused for the menu instead.
	 *
	 * @param string $id Starter id.
	 * @return array|\WP_Error Summary: created, skipped, front_page, settings.
	 */
	public static function import( $id ) {
		$starters = self::all();
		if ( ! isset( $starters[ $id ] ) ) {
			return new \WP_Error( 'theme_guru_not_found', __( 'Starter site not found.', 'theme-guru' ), array( 'status' => 404 ) );
		}
		if ( ! Theme_Json::applies() ) {
			return new \WP_Error( 'theme_guru_theme_inactive', __( 'Please switch on the Guru Base theme first.', 'theme-guru' ), array( 'status' => 409 ) );
		}
		if ( ! current_user_can( 'publish_pages' ) || ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error( 'theme_guru_forbidden', __( 'Your account cannot create pages or change the home page.', 'theme-guru' ), array( 'status' => 403 ) );
		}

		$starter = $starters[ $id ];
		$created = array();
		$skipped = array();
		$ids     = array();
		$front   = 0;
		$blog    = 0;

		foreach ( $starter['pages'] ?? array() as $page ) {
			$slug     = sanitize_title( $page['slug'] );
			$existing = self::find_page( $id, $slug );
			if ( $existing ) {
				$ids[ $slug ] = $existing;
				$skipped[]    = $page['title'];
			} else {
				$post_id = wp_insert_post(
					wp_slash(
						array(
							'post_type'    => 'page',
							'post_status'  => 'publish',
							'post_title'   => sanitize_text_field( $page['title'] ),
							'post_name'    => $slug,
							'post_content' => self::build_content( $page['sections'] ?? array() ),
							'meta_input'   => array( self::META => $id . ':' . $slug ),
						)
					),
					true
				);
				if ( is_wp_error( $post_id ) ) {
					return $post_id;
				}
				if ( ! empty( $page['template'] ) ) {
					update_post_meta( $post_id, '_wp_page_template', sanitize_key( $page['template'] ) );
				}
				$ids[ $slug ] = $post_id;
				$created[]    = $page['title'];
			}
			if ( ! empty( $page['front'] ) ) {
				$front = $ids[ $slug ];
			}
			if ( ! empty( $page['blog'] ) ) {
				$blog = $ids[ $slug ];
			}
		}

		if ( $front ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front );
		}
		if ( $blog ) {
			update_option( 'page_for_posts', $blog );
		}

		if ( ! empty( $starter['menu'] ) ) {
			self::create_menu( $id, $starter['name'], $starter['menu'], $ids );
		}

		return array(
			'created'    => $created,
			'skipped'    => $skipped,
			'front_page' => $front,
			'settings'   => Settings::sanitize( $starter['settings'] ?? array() ),
		);
	}

	/**
	 * Page already created by this starter, or any page at that address.
	 *
	 * @param string $starter_id Starter id.
	 * @param string $slug       Page slug.
	 * @return int Post ID or 0.
	 */
	private static function find_page( $starter_id, $slug ) {
		$tagged = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $starter_id . ':' . $slug, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $tagged ) {
			return (int) $tagged[0];
		}
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		return ( $page && 'trash' !== $page->post_status ) ? (int) $page->ID : 0;
	}

	/**
	 * Expand pattern sections into block markup.
	 *
	 * @param array $sections Sections.
	 * @return string
	 */
	public static function build_content( array $sections ) {
		$registry = \WP_Block_Patterns_Registry::get_instance();
		$parts    = array();
		foreach ( $sections as $section ) {
			if ( isset( $section['blocks'] ) ) {
				// Raw block markup from our own starter files (wp_insert_post applies kses for users without unfiltered_html).
				$parts[] = (string) $section['blocks'];
				continue;
			}
			$pattern = $registry->get_registered( $section['pattern'] ?? '' );
			if ( ! $pattern || empty( $pattern['content'] ) ) {
				continue;
			}
			$content = $pattern['content'];
			foreach ( (array) ( $section['replace'] ?? array() ) as $from => $to ) {
				$content = str_replace( esc_html( $from ), esc_html( $to ), $content );
			}
			$parts[] = self::localize_images( $content );
		}
		return implode( "\n\n", $parts );
	}

	/**
	 * Copy theme placeholder images into the Media Library so pages keep working
	 * even if the theme is later changed, and point the content at the copies.
	 *
	 * @param string $content Block markup.
	 * @return string
	 */
	private static function localize_images( $content ) {
		$base = trailingslashit( get_template_directory_uri() ) . 'assets/images/';
		if ( false === strpos( $content, $base ) ) {
			return $content;
		}
		preg_match_all( '#' . preg_quote( $base, '#' ) . '([a-z0-9-]+\.(?:png|jpe?g|webp))#i', $content, $matches );
		foreach ( array_unique( $matches[1] ) as $file ) {
			$url = self::media_url( $file );
			if ( $url ) {
				$content = str_replace( $base . $file, $url, $content );
			}
		}
		return $content;
	}

	/**
	 * Media Library URL for a theme image (imported once, then reused).
	 *
	 * @param string $file File name in the theme's assets/images.
	 * @return string|null
	 */
	private static function media_url( $file ) {
		$cache = get_option( self::MEDIA_CACHE, array() );
		$cache = is_array( $cache ) ? $cache : array();
		if ( ! empty( $cache[ $file ] ) && wp_get_attachment_url( $cache[ $file ] ) ) {
			return wp_get_attachment_url( $cache[ $file ] );
		}
		$source = get_template_directory() . '/assets/images/' . $file;
		if ( ! file_exists( $source ) || ! current_user_can( 'upload_files' ) ) {
			return null;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = wp_tempnam( $file );
		if ( ! $tmp || ! copy( $source, $tmp ) ) {
			return null;
		}
		$id = media_handle_sideload(
			array(
				'name'     => 'starter-' . $file,
				'tmp_name' => $tmp,
			),
			0,
			__( 'Placeholder picture (replace me)', 'theme-guru' )
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return null;
		}
		update_post_meta( $id, self::META, 'media' );
		$cache[ $file ] = $id;
		update_option( self::MEDIA_CACHE, $cache, false );
		return wp_get_attachment_url( $id );
	}

	/**
	 * Create a navigation menu linking the starter pages.
	 *
	 * @param string $id     Starter id.
	 * @param string $name   Starter name.
	 * @param array  $slugs  Page slugs, in order.
	 * @param array  $ids    slug => post ID.
	 */
	private static function create_menu( $id, $name, array $slugs, array $ids ) {
		$existing = get_posts(
			array(
				'post_type'      => 'wp_navigation',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $existing ) {
			// Republish so it becomes the most recent menu (the one the theme shows).
			wp_update_post(
				array(
					'ID'            => $existing[0],
					'post_date'     => current_time( 'mysql' ),
					'post_date_gmt' => current_time( 'mysql', true ),
				)
			);
			return;
		}

		$links = '';
		foreach ( $slugs as $slug ) {
			$slug = sanitize_title( $slug );
			if ( empty( $ids[ $slug ] ) ) {
				continue;
			}
			$page_id = (int) $ids[ $slug ];
			$attrs   = array(
				'label' => get_the_title( $page_id ),
				'type'  => 'page',
				'id'    => $page_id,
				'url'   => get_permalink( $page_id ),
				'kind'  => 'post-type',
			);
			$links  .= '<!-- wp:navigation-link ' . serialize_block_attributes( $attrs ) . ' /-->';
		}
		if ( '' === $links ) {
			return;
		}
		wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'wp_navigation',
					'post_status'  => 'publish',
					/* translators: %s: starter name, e.g. Business */
					'post_title'   => sprintf( __( '%s menu', 'theme-guru' ), $name ),
					'post_content' => $links,
					'meta_input'   => array( self::META => $id ),
				)
			)
		);
	}

	/**
	 * Move everything created by starters to the trash.
	 *
	 * @return int Number of items trashed.
	 */
	public static function remove_content() {
		$items = get_posts(
			array(
				'post_type'      => array( 'page', 'wp_navigation' ),
				'post_status'    => 'any',
				'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page
				'fields'         => 'ids',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$front = (int) get_option( 'page_on_front' );
		foreach ( $items as $item ) {
			wp_trash_post( $item );
			if ( $item === $front ) {
				update_option( 'show_on_front', 'posts' );
				update_option( 'page_on_front', 0 );
			}
			if ( (int) get_option( 'page_for_posts' ) === $item ) {
				update_option( 'page_for_posts', 0 );
			}
		}
		return count( $items );
	}

	/**
	 * Does the site contain starter content?
	 *
	 * @return bool
	 */
	public static function has_content() {
		return (bool) get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}
}
