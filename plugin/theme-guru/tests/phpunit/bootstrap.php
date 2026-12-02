<?php
/**
 * PHPUnit bootstrap (runs inside wp-env's tests-cli container).
 *
 * @package ThemeGuru
 */

$theme_guru_tests_dir = getenv( 'WP_TESTS_DIR' ) ? getenv( 'WP_TESTS_DIR' ) : '/wordpress-phpunit';

if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' );
}

require_once $theme_guru_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		// Boot with Guru Base active so its functions.php and patterns load like on a real site.
		update_option( 'template', 'guru-base' );
		update_option( 'stylesheet', 'guru-base' );
		// Theme Guru only boots when License Guru unlocks it.
		$license_guru = dirname( __DIR__, 3 ) . '/license-guru/license-guru.php'; // wp-env mounts it beside this plugin.
		if ( is_file( $license_guru ) ) {
			require $license_guru;
		} elseif ( ! function_exists( 'license_guru_is_unlocked' ) ) {
			/**
			 * Test stub: License Guru is not mounted in this container.
			 *
			 * @return bool
			 */
			function license_guru_is_unlocked() {
				return true;
			}
		}
		require dirname( __DIR__, 2 ) . '/theme-guru.php';
	}
);

require $theme_guru_tests_dir . '/includes/bootstrap.php';
require __DIR__ . '/class-testcase.php';
