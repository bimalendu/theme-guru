<?php
/**
 * Admin integration: the "Design" menu, assets, first-run redirect, notices.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screens.
 */
class Admin {

	const SLUG = 'theme-guru';

	/**
	 * Page hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_redirect' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( THEME_GURU_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 80 );
	}

	/**
	 * URL of the wizard.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Top-level "Design" menu, near the top so it is easy to find.
	 */
	public static function menu() {
		self::$hook = add_menu_page(
			__( 'Design your site', 'theme-guru' ),
			__( 'Design', 'theme-guru' ),
			'edit_theme_options',
			self::SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-art',
			3
		);
	}

	/**
	 * After activation, go straight to the wizard (once).
	 */
	public static function maybe_redirect() {
		if ( ! get_option( Plugin::REDIRECT_OPTION ) ) {
			return;
		}
		delete_option( Plugin::REDIRECT_OPTION );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of core's bulk-activate flag.
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * App mount point.
	 */
	public static function render() {
		echo '<div class="wrap theme-guru-wrap"><h1 class="screen-reader-text">' . esc_html__( 'Design your site', 'theme-guru' ) . '</h1>';
		echo '<div id="theme-guru-root"><p class="theme-guru-loading">' . esc_html__( 'Loading the design tools…', 'theme-guru' ) . '</p></div>';
		echo '<noscript>' . esc_html__( 'Theme Guru needs JavaScript turned on in your browser.', 'theme-guru' ) . '</noscript></div>';
	}

	/**
	 * Base URL for the theme's font files (installed theme, else the bundled copy).
	 *
	 * @return string
	 */
	private static function theme_base_url() {
		$theme = wp_get_theme( THEME_GURU_THEME_SLUG );
		if ( $theme->exists() ) {
			return trailingslashit( $theme->get_stylesheet_directory_uri() );
		}
		return THEME_GURU_URL . 'bundled-theme/' . THEME_GURU_THEME_SLUG . '/';
	}

	/**
	 * Font-face rules so font pairings can be previewed in the wizard.
	 *
	 * @return string
	 */
	public static function font_face_css() {
		$base = self::theme_base_url();
		$css  = '';
		foreach ( Presets::fonts() as $font ) {
			foreach ( $font['fontFace'] as $face ) {
				$src  = str_replace( 'file:./', $base, $face['src'][0] );
				$css .= sprintf(
					"@font-face{font-family:'%s';font-style:%s;font-weight:%s;font-display:swap;src:url('%s') format('woff2');unicode-range:%s;}\n",
					esc_attr( $face['fontFamily'] ),
					esc_attr( $face['fontStyle'] ),
					esc_attr( $face['fontWeight'] ),
					esc_url( $src ),
					esc_attr( $face['unicodeRange'] )
				);
			}
		}
		return $css;
	}

	/**
	 * Scripts and styles for the wizard page.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		$asset_file = THEME_GURU_DIR . 'build/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Theme Guru is missing its build files. Please reinstall the plugin from the release zip.', 'theme-guru' ) . '</p></div>';
				}
			);
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_media();
		wp_enqueue_script( 'theme-guru-app', THEME_GURU_URL . 'build/index.js', $asset['dependencies'], $asset['version'], array( 'in_footer' => true ) );
		wp_set_script_translations( 'theme-guru-app', 'theme-guru', THEME_GURU_DIR . 'languages' );
		wp_enqueue_style( 'wp-components' );
		wp_enqueue_style( 'theme-guru-app', THEME_GURU_URL . 'build/style-index.css', array( 'wp-components' ), $asset['version'] );
		wp_add_inline_style( 'theme-guru-app', self::font_face_css() );

		$fonts = array();
		foreach ( Presets::fonts() as $slug => $font ) {
			$fonts[ $slug ] = array(
				'name'       => $font['name'],
				'fontFamily' => $font['fontFamily'],
			);
		}

		$config = array(
			'version'  => THEME_GURU_VERSION,
			'presets'  => array(
				'palettes' => Presets::palettes(),
				'pairings' => Presets::pairings(),
				'fonts'    => $fonts,
			),
			'urls'     => array(
				'home'           => home_url( '/' ),
				'siteEditor'     => admin_url( 'site-editor.php' ),
				'navigation'     => admin_url( 'site-editor.php?p=%2Fnavigation' ),
				'styles'         => admin_url( 'site-editor.php?p=%2Fstyles' ),
				'pages'          => admin_url( 'edit.php?post_type=page' ),
				'newPage'        => admin_url( 'post-new.php?post_type=page' ),
				'readingOptions' => admin_url( 'options-reading.php' ),
				'adminPost'      => admin_url( 'admin-post.php' ),
				'themes'         => admin_url( 'themes.php' ),
			),
			'nonces'   => array(
				'exportTheme'  => wp_create_nonce( 'theme_guru_export_theme' ),
				'downloadBase' => wp_create_nonce( 'theme_guru_download_base' ),
			),
			'zipReady' => class_exists( '\ZipArchive' ),
		);
		wp_add_inline_script( 'theme-guru-app', 'window.themeGuru = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Friendly nudge until the wizard has been completed.
	 */
	public static function notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes', 'plugins' ), true ) ) {
			return;
		}
		if ( Settings::is_setup_complete() || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>%s</strong> %s <a class="button button-primary" href="%s" style="margin-left:8px">%s</a></p></div>',
			esc_html__( 'Make your site look great in a few minutes.', 'theme-guru' ),
			esc_html__( 'Theme Guru will guide you step by step. No coding needed.', 'theme-guru' ),
			esc_url( self::url() ),
			esc_html__( 'Start designing', 'theme-guru' )
		);
	}

	/**
	 * "Design my site" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Design my site', 'theme-guru' ) . '</a>' );
		return $links;
	}

	/**
	 * "Design" shortcut in the admin bar when viewing the site.
	 *
	 * @param \WP_Admin_Bar $bar Admin bar.
	 */
	public static function admin_bar( $bar ) {
		if ( is_admin() || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'theme-guru',
				'title' => '<span class="ab-icon dashicons dashicons-art" aria-hidden="true"></span>' . esc_html__( 'Design', 'theme-guru' ),
				'href'  => self::url(),
			)
		);
	}
}
