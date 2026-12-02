<?php
/**
 * Live preview: lets the wizard show unsaved (draft) settings on the real site
 * inside an iframe. Only the user who owns the draft, with a valid nonce, sees it.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preview handling.
 */
class Preview {

	const QUERY_ARG = 'theme_guru_preview';
	const NONCE_ARG = 'tg_nonce';
	const NONCE     = 'theme_guru_preview';

	/**
	 * Cached result of is_active().
	 *
	 * @var bool|null
	 */
	private static $active = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'prepare_request' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Is the current request a valid preview request?
	 *
	 * @return bool
	 */
	public static function is_active() {
		if ( null !== self::$active ) {
			return self::$active;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- verified below.
		if ( empty( $_GET[ self::QUERY_ARG ] ) || empty( $_GET[ self::NONCE_ARG ] ) || is_admin() ) {
			self::$active = false;
			return false;
		}
		if ( ! did_action( 'plugins_loaded' ) || ! function_exists( 'wp_verify_nonce' ) ) {
			return false; // Too early to know; don't cache.
		}
		$nonce = sanitize_text_field( wp_unslash( $_GET[ self::NONCE_ARG ] ) );
		// phpcs:enable
		self::$active = current_user_can( 'edit_theme_options' ) && false !== wp_verify_nonce( $nonce, self::NONCE );
		return self::$active;
	}

	/**
	 * Reset the cached state (tests).
	 */
	public static function reset_state() {
		self::$active = null;
	}

	/**
	 * Transient key for a user's draft.
	 *
	 * @param int $user_id User.
	 * @return string
	 */
	private static function key( $user_id ) {
		return 'theme_guru_draft_' . (int) $user_id;
	}

	/**
	 * Current user's draft settings, or null.
	 *
	 * @return array|null
	 */
	public static function get_draft() {
		$draft = get_transient( self::key( get_current_user_id() ) );
		return is_array( $draft ) ? $draft : null;
	}

	/**
	 * Store a draft for the current user.
	 *
	 * @param array $settings Settings (sanitised before storing).
	 * @return array
	 */
	public static function set_draft( array $settings ) {
		$clean = Settings::sanitize( $settings, Settings::get_saved() );
		set_transient( self::key( get_current_user_id() ), $clean, DAY_IN_SECONDS );
		return $clean;
	}

	/**
	 * Remove the current user's draft.
	 */
	public static function clear_draft() {
		delete_transient( self::key( get_current_user_id() ) );
	}

	/**
	 * Front-end URL that shows the draft.
	 *
	 * @param string $url Base URL (defaults to the home page).
	 * @return string
	 */
	public static function url( $url = '' ) {
		return add_query_arg(
			array(
				self::QUERY_ARG => 1,
				self::NONCE_ARG => wp_create_nonce( self::NONCE ),
			),
			$url ? $url : home_url( '/' )
		);
	}

	/**
	 * No caching, no admin bar while previewing.
	 */
	public static function prepare_request() {
		if ( ! self::is_active() ) {
			return;
		}
		nocache_headers();
		show_admin_bar( false );
	}

	/**
	 * Script that keeps navigation inside the preview and applies instant changes.
	 */
	public static function enqueue() {
		if ( ! self::is_active() ) {
			return;
		}
		wp_enqueue_script(
			'theme-guru-preview',
			THEME_GURU_URL . 'assets/preview.js',
			array(),
			THEME_GURU_VERSION,
			array( 'in_footer' => true )
		);
		wp_add_inline_script(
			'theme-guru-preview',
			'window.themeGuruPreview = ' . wp_json_encode(
				array(
					'query'  => array(
						self::QUERY_ARG => 1,
						self::NONCE_ARG => wp_create_nonce( self::NONCE ),
					),
					'origin' => untrailingslashit( admin_url() ),
				)
			) . ';',
			'before'
		);
	}
}
