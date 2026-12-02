<?php
/**
 * Installs and activates the bundled Guru Base theme so users never have to
 * find, download or upload a theme themselves.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme installer.
 */
class Theme_Installer {

	/**
	 * Path of the theme copy shipped inside the plugin.
	 *
	 * @return string
	 */
	public static function bundled_path() {
		return THEME_GURU_DIR . 'bundled-theme/' . THEME_GURU_THEME_SLUG;
	}

	/**
	 * Installed/active status for the UI.
	 *
	 * @return array
	 */
	public static function status() {
		$theme     = wp_get_theme( THEME_GURU_THEME_SLUG );
		$installed = $theme->exists();
		$bundled   = is_dir( self::bundled_path() );
		return array(
			'installed'    => $installed,
			'active'       => Theme_Json::applies(),
			'active_name'  => wp_get_theme()->get( 'Name' ),
			'bundled'      => $bundled,
			'can_install'  => $bundled && current_user_can( 'install_themes' ),
			'can_activate' => current_user_can( 'switch_themes' ),
			'version'      => $installed ? $theme->get( 'Version' ) : null,
		);
	}

	/**
	 * Copy the bundled theme into wp-content/themes.
	 *
	 * @return true|\WP_Error
	 */
	public static function install() {
		if ( ! current_user_can( 'install_themes' ) ) {
			return new \WP_Error( 'theme_guru_forbidden', __( 'Your account is not allowed to install themes. Please ask the site owner.', 'theme-guru' ), array( 'status' => 403 ) );
		}
		if ( wp_get_theme( THEME_GURU_THEME_SLUG )->exists() ) {
			return true;
		}
		if ( ! is_dir( self::bundled_path() ) ) {
			return new \WP_Error( 'theme_guru_missing', __( 'The Guru Base theme files are missing from the plugin. Please reinstall Theme Guru.', 'theme-guru' ), array( 'status' => 500 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( 'direct' !== get_filesystem_method( array(), get_theme_root() ) || ! WP_Filesystem() ) {
			return new \WP_Error( 'theme_guru_fs', __( 'Your web host does not allow automatic theme installs. Download the theme below and upload it under Appearance → Themes → Add New → Upload Theme.', 'theme-guru' ), array( 'status' => 500 ) );
		}

		$target = trailingslashit( get_theme_root() ) . THEME_GURU_THEME_SLUG;
		wp_mkdir_p( $target );
		$result = copy_dir( self::bundled_path(), $target );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		search_theme_directories( true );
		wp_clean_themes_cache();
		return true;
	}

	/**
	 * Switch to Guru Base.
	 *
	 * @return true|\WP_Error
	 */
	public static function activate() {
		if ( ! current_user_can( 'switch_themes' ) ) {
			return new \WP_Error( 'theme_guru_forbidden', __( 'Your account is not allowed to change the theme. Please ask the site owner.', 'theme-guru' ), array( 'status' => 403 ) );
		}
		$theme = wp_get_theme( THEME_GURU_THEME_SLUG );
		if ( ! $theme->exists() ) {
			$installed = self::install();
			if ( is_wp_error( $installed ) ) {
				return $installed;
			}
			$theme = wp_get_theme( THEME_GURU_THEME_SLUG );
		}
		if ( ! $theme->exists() || ! $theme->is_allowed() ) {
			return new \WP_Error( 'theme_guru_not_allowed', __( 'The Guru Base theme could not be switched on.', 'theme-guru' ), array( 'status' => 500 ) );
		}
		switch_theme( $theme->get_stylesheet() );
		Settings::flush_caches();
		return true;
	}

	/**
	 * Stream the bundled theme as a zip (fallback for hosts that block installs).
	 */
	public static function download() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'theme-guru' ), 403 );
		}
		check_admin_referer( 'theme_guru_download_base' );
		$zip = Exporter::zip_directory( self::bundled_path(), THEME_GURU_THEME_SLUG );
		if ( is_wp_error( $zip ) ) {
			wp_die( esc_html( $zip->get_error_message() ) );
		}
		Exporter::send_zip( $zip, THEME_GURU_THEME_SLUG . '.zip' );
	}
}
