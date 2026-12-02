<?php
/**
 * Plugin Name:       Theme Guru
 * Plugin URI:        https://example.com/theme-guru
 * Description:       Design your whole website without code. Pick colours, fonts, header, footer and starter pages in a simple step-by-step wizard with a live preview.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Author:            Theme Guru
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       theme-guru
 * Requires Plugins:  license-guru
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'THEME_GURU_VERSION', '1.0.0' );
define( 'THEME_GURU_FILE', __FILE__ );
define( 'THEME_GURU_DIR', plugin_dir_path( __FILE__ ) );
define( 'THEME_GURU_URL', plugin_dir_url( __FILE__ ) );
define( 'THEME_GURU_THEME_SLUG', 'guru-base' );

require_once THEME_GURU_DIR . 'includes/class-color.php';
require_once THEME_GURU_DIR . 'includes/class-presets.php';
require_once THEME_GURU_DIR . 'includes/class-settings.php';
require_once THEME_GURU_DIR . 'includes/class-preview.php';
require_once THEME_GURU_DIR . 'includes/class-theme-json.php';
require_once THEME_GURU_DIR . 'includes/class-header-footer.php';
require_once THEME_GURU_DIR . 'includes/class-overrides.php';
require_once THEME_GURU_DIR . 'includes/class-snapshots.php';
require_once THEME_GURU_DIR . 'includes/class-theme-installer.php';
require_once THEME_GURU_DIR . 'includes/class-starters.php';
require_once THEME_GURU_DIR . 'includes/class-exporter.php';
require_once THEME_GURU_DIR . 'includes/class-importer.php';
require_once THEME_GURU_DIR . 'includes/class-rest-controller.php';
require_once THEME_GURU_DIR . 'includes/class-admin.php';
require_once THEME_GURU_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( Plugin::class, 'activate' ) );

/**
 * Whether License Guru unlocks Theme Guru.
 *
 * @return bool
 */
function is_unlocked() {
	return function_exists( 'license_guru_is_unlocked' ) && \license_guru_is_unlocked( 'theme-guru' );
}

/**
 * Boot when unlocked; otherwise only show the locked notice.
 */
function maybe_boot() {
	if ( is_unlocked() ) {
		Plugin::boot();
		return;
	}
	add_action( 'admin_notices', __NAMESPACE__ . '\\locked_notice' );
	add_action( 'network_admin_notices', __NAMESPACE__ . '\\locked_notice' );
}

/**
 * Admin notice shown while Theme Guru is locked.
 */
function locked_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	if ( function_exists( 'license_guru_settings_url' ) ) {
		$message = sprintf(
			/* translators: %s: URL of the License Guru settings page. */
			__( '<strong>Theme Guru is locked.</strong> Unlock it on the <a href="%s">License Guru</a> page.', 'theme-guru' ),
			esc_url( \license_guru_settings_url() )
		);
	} else {
		$message = __( '<strong>Theme Guru is locked.</strong> Install and activate the License Guru plugin to unlock it.', 'theme-guru' );
	}
	printf( '<div class="notice notice-warning"><p>%s</p></div>', wp_kses( $message, array( 'strong' => array(), 'a' => array( 'href' => array() ) ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
}

// License Guru may load after this file (plugins load alphabetically), so wait for plugins_loaded.
// The activation sandbox includes this file after plugins_loaded has fired, so boot right away then.
if ( did_action( 'plugins_loaded' ) ) {
	maybe_boot();
} else {
	add_action( 'plugins_loaded', __NAMESPACE__ . '\\maybe_boot', 1 );
}
