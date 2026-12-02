<?php
/**
 * Snapshots, starters, export/import and REST permissions.
 *
 * @package ThemeGuru
 */

use ThemeGuru\Exporter;
use ThemeGuru\Importer;
use ThemeGuru\Settings;
use ThemeGuru\Snapshots;
use ThemeGuru\Starters;

/**
 * @covers \ThemeGuru\Snapshots
 * @covers \ThemeGuru\Starters
 * @covers \ThemeGuru\Exporter
 * @covers \ThemeGuru\Importer
 * @covers \ThemeGuru\Rest_Controller
 */
class Features_Test extends Theme_Guru_TestCase {

	public function test_snapshot_create_and_restore() {
		Settings::update( array( 'colors' => array( 'primary' => '#111111' ) ) );
		$id = Snapshots::create( 'Dark main colour', 'manual' );
		$this->assertIsInt( $id );

		Settings::update( array( 'colors' => array( 'primary' => '#222222' ) ) );
		$restored = Snapshots::restore( $id );
		$this->assertSame( '#111111', $restored['colors']['primary'] );

		$all = Snapshots::all();
		$this->assertSame( 'Before restoring "Dark main colour"', $all[0]['label'], 'A safety snapshot is taken before restoring.' );
		$this->assertSame( '#222222', $all[0]['settings']['colors']['primary'] );
		$this->assertSame( 'manual', $all[1]['kind'] );
	}

	public function test_snapshots_are_pruned() {
		for ( $i = 0; $i < Snapshots::MAX + 5; $i++ ) {
			Snapshots::create( 'S' . $i );
		}
		$this->assertCount( Snapshots::MAX, Snapshots::all() );
	}

	public function test_restore_missing_snapshot() {
		$this->assertWPError( Snapshots::restore( 999999 ) );
	}

	public function test_all_starters_are_valid() {
		$registry = WP_Block_Patterns_Registry::get_instance();
		$starters = Starters::all();
		$this->assertCount( 5, $starters );
		foreach ( $starters as $id => $starter ) {
			$this->assertSame( $starter['settings'], array_intersect_key( $starter['settings'], Settings::defaults() ), "$id has only known setting groups." );
			foreach ( $starter['pages'] as $page ) {
				foreach ( $page['sections'] as $section ) {
					$this->assertTrue( $registry->is_registered( $section['pattern'] ), "$id uses missing pattern {$section['pattern']}." );
					$content = $registry->get_registered( $section['pattern'] )['content'];
					foreach ( array_keys( $section['replace'] ?? array() ) as $from ) {
						$this->assertStringContainsString( esc_html( $from ), $content, "$id: replacement text '$from' not found in {$section['pattern']}." );
					}
				}
			}
			foreach ( $starter['menu'] as $slug ) {
				$this->assertContains( $slug, wp_list_pluck( $starter['pages'], 'slug' ), "$id menu links to a missing page." );
			}
		}
	}

	public function test_starter_import_is_safe_and_idempotent() {
		$existing = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_name'    => 'about',
				'post_title'   => 'My own about page',
				'post_content' => 'Mine',
			)
		);

		$result = Starters::import( 'business' );
		$this->assertIsArray( $result );
		$this->assertContains( 'About', $result['skipped'], 'Existing pages are reused, not overwritten.' );
		$this->assertSame( 'Mine', get_post( $existing )->post_content );
		$this->assertContains( 'Home', $result['created'] );

		$front = get_post( (int) get_option( 'page_on_front' ) );
		$this->assertSame( 'page', get_option( 'show_on_front' ) );
		$this->assertSame( 'Home', $front->post_title );
		$this->assertStringContainsString( 'Helping local businesses grow', $front->post_content );
		$this->assertStringNotContainsString( 'wp:pattern', $front->post_content, 'Patterns are expanded into editable blocks.' );
		$this->assertSame( 'page-landing', get_page_template_slug( $front ) );

		$menus = get_posts(
			array(
				'post_type'  => 'wp_navigation',
				'meta_key'   => Starters::META,
				'meta_value' => 'business',
			)
		);
		$this->assertCount( 1, $menus );
		$this->assertStringContainsString( 'wp:navigation-link', $menus[0]->post_content );

		$again = Starters::import( 'business' );
		$this->assertSame( array(), $again['created'], 'Importing twice creates nothing new.' );

		$this->assertGreaterThan( 0, Starters::remove_content() );
		$this->assertSame( 'publish', get_post_status( $existing ), 'User pages are never trashed.' );
		$this->assertSame( 'posts', get_option( 'show_on_front' ) );
	}

	public function test_starter_import_requires_theme() {
		switch_theme( 'twentytwentyfive' );
		if ( 'twentytwentyfive' !== get_stylesheet() ) {
			$this->markTestSkipped( 'Twenty Twenty-Five is not installed.' );
		}
		$this->assertWPError( Starters::import( 'business' ) );
	}

	public function test_export_theme_files() {
		Settings::update(
			array(
				'colors'  => array( 'primary' => '#aa0000' ),
				'fonts'   => array( 'pairing' => 'classic' ),
				'header'  => array(
					'variant' => 'centered',
					'sticky'  => true,
				),
				'contact' => array( 'phone' => '+1 555 0100' ),
			)
		);
		$result = Exporter::build_theme_files( 'Acme Bakery' );
		$this->assertIsArray( $result );
		$this->assertSame( 'acme-bakery', $result['slug'] );
		$files = $result['files'];

		$this->assertStringContainsString( 'Theme Name: Acme Bakery', $files['style.css']['content'] );
		$this->assertStringContainsString( 'Text Domain: acme-bakery', $files['style.css']['content'] );
		$this->assertStringNotContainsString( 'guru_base', $files['functions.php']['content'] );
		$this->assertStringContainsString( 'acme_bakery_part_variant', $files['functions.php']['content'] );

		$json = json_decode( $files['theme.json']['content'], true );
		$this->assertIsArray( $json );
		$primary = wp_list_filter( $json['settings']['color']['palette'], array( 'slug' => 'primary' ) );
		$this->assertSame( '#aa0000', array_values( $primary )[0]['color'] );
		$this->assertNotEmpty( $json['customTemplates'] );

		$baked = $files['inc/baked-settings.php']['content'];
		$this->assertStringContainsString( "add_filter( 'acme_bakery_header_variant'", $baked );
		$this->assertStringContainsString( "'centered'", $baked );
		$this->assertStringContainsString( '+1 555 0100', $baked );
		$this->assertStringContainsString( 'guru-sticky-header', $baked );

		$fonts = preg_grep( '#^assets/fonts/#', array_keys( $files ) );
		foreach ( $fonts as $font ) {
			$this->assertMatchesRegularExpression( '#^assets/fonts/(playfair-display|source-sans-3)/#', $font, 'Only fonts in use are shipped.' );
		}
		$this->assertNotEmpty( $fonts );
	}

	public function test_export_theme_zip() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'ZipArchive missing.' );
		}
		$result = Exporter::build_theme_files( 'Zip Test' );
		$zip    = Exporter::zip_files( $result['files'], $result['slug'] );
		$this->assertFileExists( $zip );
		$archive = new ZipArchive();
		$archive->open( $zip );
		$this->assertNotFalse( $archive->locateName( 'zip-test/style.css' ) );
		$this->assertNotFalse( $archive->locateName( 'zip-test/inc/baked-settings.php' ) );
		$archive->close();
		unlink( $zip );
	}

	public function test_export_rejects_reserved_name() {
		$this->assertWPError( Exporter::build_theme_files( 'Guru Base' ) );
	}

	public function test_settings_round_trip() {
		Settings::update( array( 'colors' => array( 'primary' => '#0a0b0c' ) ) );
		$payload = wp_json_encode( Exporter::settings_payload() );
		Settings::reset();

		$result = Importer::import( $payload );
		$this->assertSame( '#0a0b0c', $result['colors']['primary'] );
		$this->assertWPError( Importer::import( '{"foo":1}' ) );
		$this->assertWPError( Importer::import( str_repeat( 'x', Importer::MAX_BYTES + 1 ) ) );
	}

	public function test_rest_permissions() {
		$server = rest_get_server();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 403, $server->dispatch( new WP_REST_Request( 'GET', '/theme-guru/v1/state' ) )->get_status() );

		wp_set_current_user( self::$admin );
		$this->assertSame( 200, $server->dispatch( new WP_REST_Request( 'GET', '/theme-guru/v1/state' ) )->get_status() );
	}

	public function test_rest_publish_takes_snapshot() {
		$request = new WP_REST_Request( 'POST', '/theme-guru/v1/publish' );
		$request->set_body_params(
			array(
				'settings'       => array( 'colors' => array( 'primary' => '#00aa00' ) ),
				'complete_setup' => true,
			)
		);
		$response = rest_get_server()->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertSame( '#00aa00', $data['settings']['colors']['primary'] );
		$this->assertTrue( $data['setup_complete'] );
		$this->assertCount( 1, $data['snapshots'] );
	}
}
