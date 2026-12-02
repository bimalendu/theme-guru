<?php
/**
 * Bootstrap.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires everything together.
 */
class Plugin {

	const REDIRECT_OPTION = 'theme_guru_activation_redirect';

	/**
	 * Register hooks.
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		Preview::init();
		Theme_Json::init();
		Header_Footer::init();
		Snapshots::init();
		Exporter::init();
		Rest_Controller::init();
		Admin::init();
	}

	/**
	 * Translations.
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'theme-guru', false, dirname( plugin_basename( THEME_GURU_FILE ) ) . '/languages' );
	}

	/**
	 * Activation: send the user straight to the wizard.
	 *
	 * @param bool $network_wide Network activation.
	 */
	public static function activate( $network_wide = false ) {
		if ( ! $network_wide ) {
			update_option( self::REDIRECT_OPTION, 1, false );
		}
	}
}
