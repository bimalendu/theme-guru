<?php
/**
 * Shared test setup.
 *
 * @package ThemeGuru
 */

use ThemeGuru\Preview;
use ThemeGuru\Settings;

/**
 * Base test case: Guru Base active, clean settings, admin user.
 */
abstract class Theme_Guru_TestCase extends WP_UnitTestCase {

	/**
	 * Admin user ID.
	 *
	 * @var int
	 */
	protected static $admin;

	/**
	 * Create fixtures.
	 *
	 * @param WP_UnitTest_Factory $factory Factory.
	 */
	public static function wpSetUpBeforeClass( $factory ) {
		self::$admin = $factory->user->create( array( 'role' => 'administrator' ) );
	}

	/**
	 * Per-test setup.
	 */
	public function set_up() {
		parent::set_up();
		switch_theme( 'guru-base' );
		delete_option( Settings::OPTION );
		Preview::reset_state();
		Settings::flush_caches();
		wp_set_current_user( self::$admin );
	}

	/**
	 * Per-test teardown.
	 */
	public function tear_down() {
		unset( $_GET['theme_guru_preview'], $_GET['tg_nonce'] );
		Preview::reset_state();
		Settings::flush_caches();
		parent::tear_down();
	}
}
