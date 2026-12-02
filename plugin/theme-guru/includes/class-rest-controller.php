<?php
/**
 * REST API used by the wizard (namespace theme-guru/v1).
 *
 * Every route requires the edit_theme_options capability; the REST nonce is
 * checked by core's cookie authentication.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST controller.
 */
class Rest_Controller {

	const NS = 'theme-guru/v1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Permission callback.
	 *
	 * @return bool
	 */
	public static function can_edit() {
		return current_user_can( 'edit_theme_options' );
	}

	/**
	 * Register routes.
	 */
	public static function register_routes() {
		$settings_arg = array(
			'settings' => array(
				'type'     => 'object',
				'required' => true,
			),
		);
		$routes       = array(
			'/state'                              => array( 'GET', 'get_state' ),
			'/draft'                              => array( 'POST', 'save_draft', $settings_arg ),
			'/publish'                            => array( 'POST', 'publish', $settings_arg ),
			'/setup-complete'                     => array( 'POST', 'setup_complete' ),
			'/snapshots'                          => array( 'GET', 'list_snapshots' ),
			'/snapshots/create'                   => array( 'POST', 'create_snapshot' ),
			'/snapshots/(?P<id>\d+)/restore'      => array( 'POST', 'restore_snapshot' ),
			'/snapshots/(?P<id>\d+)'              => array( 'DELETE', 'delete_snapshot' ),
			'/reset'                              => array( 'POST', 'reset' ),
			'/starters/(?P<id>[a-z0-9-]+)/import' => array( 'POST', 'import_starter' ),
			'/starters/remove'                    => array( 'POST', 'remove_starter_content' ),
			'/export'                             => array( 'GET', 'export_settings' ),
			'/import'                             => array( 'POST', 'import_settings' ),
			'/theme/activate'                     => array( 'POST', 'activate_theme' ),
			'/overrides/(?P<target>header|footer|styles)/reset' => array( 'POST', 'reset_override' ),
		);
		foreach ( $routes as $route => $def ) {
			register_rest_route(
				self::NS,
				$route,
				array(
					'methods'             => $def[0],
					'callback'            => array( __CLASS__, $def[1] ),
					'permission_callback' => array( __CLASS__, 'can_edit' ),
					'args'                => $def[2] ?? array(),
				)
			);
		}
	}

	/**
	 * Everything the wizard needs in one request.
	 *
	 * @return \WP_REST_Response
	 */
	public static function get_state() {
		return rest_ensure_response( self::state() );
	}

	/**
	 * State payload.
	 *
	 * @return array
	 */
	public static function state() {
		$logo_id = (int) get_option( 'site_logo' );
		return array(
			'settings'          => Settings::get_saved(),
			'defaults'          => Settings::defaults(),
			'setup_complete'    => Settings::is_setup_complete(),
			'theme'             => Theme_Installer::status(),
			'overrides'         => Theme_Json::applies() ? Overrides::status() : array(
				'header' => false,
				'footer' => false,
				'styles' => false,
			),
			'starters'          => Starters::summaries(),
			'has_starter_pages' => Starters::has_content(),
			'snapshots'         => Snapshots::all(),
			'site'              => array(
				'title'       => get_bloginfo( 'name' ),
				'description' => get_bloginfo( 'description' ),
				'logo_id'     => $logo_id,
				'logo_url'    => $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '',
				'home'        => home_url( '/' ),
			),
			'preview_url'       => Preview::url(),
			'preview_pages'     => self::preview_pages(),
		);
	}

	/**
	 * A few real URLs the preview can switch between.
	 *
	 * @return array[]
	 */
	private static function preview_pages() {
		$pages = array(
			array(
				'label' => __( 'Home page', 'theme-guru' ),
				'url'   => home_url( '/' ),
			),
		);
		$post  = get_posts(
			array(
				'numberposts' => 1,
				'post_status' => 'publish',
			)
		);
		if ( $post ) {
			$pages[] = array(
				'label' => __( 'A blog post', 'theme-guru' ),
				'url'   => get_permalink( $post[0] ),
			);
		}
		$page = get_posts(
			array(
				'post_type'   => 'page',
				'numberposts' => 1,
				'post_status' => 'publish',
				'exclude'     => array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ),
				'orderby'     => 'menu_order date',
				'order'       => 'ASC',
			)
		);
		if ( $page ) {
			$pages[] = array(
				'label' => __( 'A page', 'theme-guru' ),
				'url'   => get_permalink( $page[0] ),
			);
		}
		$pages[] = array(
			'label' => __( 'Page not found', 'theme-guru' ),
			'url'   => home_url( '/this-page-does-not-exist-' . wp_rand( 100, 999 ) . '/' ),
		);
		return $pages;
	}

	/**
	 * Store a draft for the live preview.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function save_draft( \WP_REST_Request $request ) {
		$draft = Preview::set_draft( (array) $request['settings'] );
		return rest_ensure_response(
			array(
				'settings'    => $draft,
				'preview_url' => Preview::url(),
			)
		);
	}

	/**
	 * Publish settings (snapshot first).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function publish( \WP_REST_Request $request ) {
		$label = $request['label'] ? sanitize_text_field( $request['label'] ) : __( 'Before publishing changes', 'theme-guru' );
		Snapshots::create( $label );
		Settings::update( (array) $request['settings'] );
		if ( $request['complete_setup'] ) {
			Settings::set_setup_complete( true );
		}
		Preview::clear_draft();
		return rest_ensure_response( self::state() );
	}

	/**
	 * Mark the first-run wizard done (or re-open it).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function setup_complete( \WP_REST_Request $request ) {
		Settings::set_setup_complete( null === $request['complete'] ? true : rest_sanitize_boolean( $request['complete'] ) );
		return rest_ensure_response( self::state() );
	}

	/**
	 * List snapshots.
	 *
	 * @return \WP_REST_Response
	 */
	public static function list_snapshots() {
		return rest_ensure_response( Snapshots::all() );
	}

	/**
	 * Save a named snapshot.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function create_snapshot( \WP_REST_Request $request ) {
		$label  = $request['label'] ? sanitize_text_field( $request['label'] ) : __( 'Saved design', 'theme-guru' );
		$result = Snapshots::create( $label, 'manual' );
		return is_wp_error( $result ) ? $result : rest_ensure_response( self::state() );
	}

	/**
	 * Restore a snapshot.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function restore_snapshot( \WP_REST_Request $request ) {
		$result = Snapshots::restore( (int) $request['id'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( self::state() );
	}

	/**
	 * Delete a snapshot.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function delete_snapshot( \WP_REST_Request $request ) {
		Snapshots::delete( (int) $request['id'] );
		return rest_ensure_response( self::state() );
	}

	/**
	 * Reset the design to defaults (snapshot first).
	 *
	 * @return \WP_REST_Response
	 */
	public static function reset() {
		Snapshots::create( __( 'Before resetting to the default design', 'theme-guru' ) );
		Settings::reset();
		Preview::clear_draft();
		return rest_ensure_response( self::state() );
	}

	/**
	 * Import a starter site's pages and menu. The design itself is returned and
	 * applied by the wizard as a draft, so the user can still tweak it.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function import_starter( \WP_REST_Request $request ) {
		$result = Starters::import( (string) $request['id'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$state           = self::state();
		$state['import'] = $result;
		return rest_ensure_response( $state );
	}

	/**
	 * Trash starter pages and menus.
	 *
	 * @return \WP_REST_Response
	 */
	public static function remove_starter_content() {
		$count            = Starters::remove_content();
		$state            = self::state();
		$state['removed'] = $count;
		return rest_ensure_response( $state );
	}

	/**
	 * Download the settings file.
	 *
	 * @return \WP_REST_Response
	 */
	public static function export_settings() {
		return rest_ensure_response( Exporter::settings_payload() );
	}

	/**
	 * Import a settings file.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function import_settings( \WP_REST_Request $request ) {
		$result = Importer::import( $request['data'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( self::state() );
	}

	/**
	 * Install (if needed) and switch to Guru Base.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function activate_theme() {
		$result = Theme_Installer::activate();
		return is_wp_error( $result ) ? $result : rest_ensure_response( self::state() );
	}

	/**
	 * Undo a Site Editor customisation.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function reset_override( \WP_REST_Request $request ) {
		$target = (string) $request['target'];
		/* translators: %s: header, footer or styles */
		Snapshots::create( sprintf( __( 'Before resetting Site Editor %s changes', 'theme-guru' ), $target ) );
		$result = Overrides::reset( $target );
		return is_wp_error( $result ) ? $result : rest_ensure_response( self::state() );
	}
}
