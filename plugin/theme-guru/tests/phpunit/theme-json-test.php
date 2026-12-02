<?php
/**
 * theme.json bridge, header/footer and preview.
 *
 * @package ThemeGuru
 */

use ThemeGuru\Header_Footer;
use ThemeGuru\Preview;
use ThemeGuru\Settings;
use ThemeGuru\Theme_Json;

/**
 * @covers \ThemeGuru\Theme_Json
 * @covers \ThemeGuru\Header_Footer
 * @covers \ThemeGuru\Preview
 */
class Theme_Json_Test extends Theme_Guru_TestCase {

	/**
	 * Palette as slug => color from merged global settings.
	 *
	 * @return array
	 */
	private function palette() {
		$out = array();
		foreach ( wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) as $item ) {
			$out[ $item['slug'] ] = $item['color'];
		}
		return $out;
	}

	public function test_settings_reach_global_settings() {
		Settings::update(
			array(
				'colors' => array( 'primary' => '#aa0000' ),
				'layout' => array( 'content_width' => 800 ),
			)
		);
		$palette = $this->palette();
		$this->assertSame( '#aa0000', $palette['primary'] );
		$this->assertSame( '#ffffff', $palette['on-primary'], 'Dark main colour gets white button text.' );

		Settings::update( array( 'colors' => array( 'primary' => '#facc15' ) ) );
		$this->assertSame( '#111111', $this->palette()['on-primary'], 'Light main colour gets dark button text.' );
		$this->assertSame( '800px', wp_get_global_settings( array( 'layout', 'contentSize' ) ) );
	}

	public function test_global_stylesheet_contains_custom_color() {
		Settings::update( array( 'colors' => array( 'accent' => '#123456' ) ) );
		$this->assertStringContainsString( '--wp--preset--color--accent: #123456', wp_get_global_stylesheet( array( 'variables' ) ) );
	}

	public function test_not_applied_to_other_themes() {
		switch_theme( 'twentytwentyfive' );
		if ( 'twentytwentyfive' !== get_stylesheet() ) {
			$this->markTestSkipped( 'Twenty Twenty-Five is not installed.' );
		}
		Settings::update( array( 'colors' => array( 'primary' => '#ff0000' ) ) );
		$this->assertNotContains( '#ff0000', $this->palette() );
	}

	public function test_font_pairing() {
		$families = Theme_Json::font_families( 'classic' );
		$this->assertSame( 'heading', $families[0]['slug'] );
		$this->assertStringContainsString( 'Playfair Display', $families[0]['fontFamily'] );
		$this->assertStringContainsString( 'Source Sans 3', $families[1]['fontFamily'] );
		$this->assertNotEmpty( $families[0]['fontFace'] );
		$this->assertStringStartsWith( 'file:./assets/fonts/playfair-display/', $families[0]['fontFace'][0]['src'][0] );

		$same = Theme_Json::font_families( 'modern' );
		$this->assertArrayNotHasKey( 'fontFace', $same[0], 'A font used twice is only declared once.' );

		$system = Theme_Json::font_families( 'system' );
		$this->assertArrayNotHasKey( 'fontFace', $system[1], 'Device fonts need no files.' );
	}

	public function test_every_font_file_exists_in_theme() {
		foreach ( \ThemeGuru\Presets::fonts() as $font ) {
			foreach ( $font['fontFace'] as $face ) {
				$path = get_template_directory() . '/' . substr( $face['src'][0], strlen( 'file:./' ) );
				$this->assertFileExists( $path );
			}
		}
	}

	public function test_button_styles_and_radius() {
		$pill = Theme_Json::build( Settings::sanitize( array( 'layout' => array( 'buttons' => 'pill' ) ) ) );
		$this->assertSame( '999px', $pill['settings']['custom']['radius']['button'] );

		$outline = Theme_Json::build( Settings::sanitize( array( 'layout' => array( 'buttons' => 'outline' ) ) ) );
		$this->assertSame( 'transparent', $outline['styles']['elements']['button']['color']['background'] );

		$sharp = Theme_Json::build( Settings::sanitize( array( 'layout' => array( 'roundness' => 'sharp' ) ) ) );
		$this->assertSame( '0px', $sharp['settings']['custom']['radius']['medium'] );
	}

	public function test_spacing_and_font_scale() {
		$airy    = Theme_Json::build( Settings::sanitize( array( 'layout' => array( 'spacing' => 'airy' ) ) ) );
		$compact = Theme_Json::build( Settings::sanitize( array( 'layout' => array( 'spacing' => 'compact' ) ) ) );
		$this->assertNotSame( $airy['settings']['spacing']['spacingSizes'][5]['size'], $compact['settings']['spacing']['spacingSizes'][5]['size'] );

		$large = Theme_Json::build( Settings::sanitize( array( 'fonts' => array( 'size' => 'large' ) ) ) );
		$this->assertSame( '1.238rem', $large['settings']['typography']['fontSizes'][1]['fluid']['max'] );
	}

	public function test_header_and_footer_variants() {
		Settings::update(
			array(
				'header' => array( 'variant' => 'banner' ),
				'footer' => array( 'variant' => 'cta' ),
			)
		);
		$this->assertSame( 'banner', guru_base_part_variant( 'header' ) );
		$this->assertSame( 'cta', guru_base_part_variant( 'footer' ) );

		// Render the dispatcher pattern directly (the registry caches content per request).
		ob_start();
		include get_template_directory() . '/patterns/header.php';
		$this->assertStringContainsString( 'has-primary-background-color', ob_get_clean() );
	}

	public function test_site_details_mapping() {
		$settings = Settings::sanitize(
			array(
				'contact' => array( 'email' => 'hi@example.com' ),
				'social'  => array( 'instagram' => 'https://instagram.com/me' ),
				'footer'  => array( 'cta_heading' => 'Call us' ),
				'header'  => array(
					'button_label' => 'Book',
					'button_url'   => '/book/',
				),
			)
		);
		$details  = Header_Footer::site_details(
			array(
				'cta' => array(
					'heading' => 'Default',
					'label'   => 'Default label',
				),
			),
			$settings
		);
		$this->assertSame( 'hi@example.com', $details['email'] );
		$this->assertSame( array( 'instagram' => 'https://instagram.com/me' ), $details['social'] );
		$this->assertSame( 'Call us', $details['cta']['heading'] );
		$this->assertSame( 'Default label', $details['cta']['label'], 'Empty CTA fields keep the theme default.' );
		$this->assertSame( 'Book', $details['header_button']['label'] );
	}

	public function test_sticky_header_class() {
		$block = array( 'attrs' => array( 'slug' => 'header' ) );
		$this->assertSame( '<header class="x">a</header>', Header_Footer::sticky_header( '<header class="x">a</header>', $block ) );

		Settings::update( array( 'header' => array( 'sticky' => true ) ) );
		$this->assertStringContainsString( 'guru-sticky-header', Header_Footer::sticky_header( '<header class="x">a</header>', $block ) );
		$this->assertStringNotContainsString( 'guru-sticky-header', Header_Footer::sticky_header( '<footer>a</footer>', array( 'attrs' => array( 'slug' => 'footer' ) ) ) );
	}

	public function test_preview_requires_nonce_and_capability() {
		Preview::set_draft( array( 'colors' => array( 'primary' => '#00ff00' ) ) );

		$_GET['theme_guru_preview'] = '1';
		$_GET['tg_nonce']           = 'bad';
		Preview::reset_state();
		$this->assertFalse( Preview::is_active() );
		$this->assertSame( '#1d4ed8', Settings::get()['colors']['primary'] );

		$_GET['tg_nonce'] = wp_create_nonce( Preview::NONCE );
		Preview::reset_state();
		$this->assertTrue( Preview::is_active() );
		$this->assertSame( '#00ff00', Settings::get()['colors']['primary'], 'Owner sees the draft.' );
		$this->assertSame( '#1d4ed8', Settings::get_saved()['colors']['primary'], 'Published settings are untouched.' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$_GET['tg_nonce'] = wp_create_nonce( Preview::NONCE );
		Preview::reset_state();
		$this->assertFalse( Preview::is_active(), 'Editors cannot preview theme changes.' );
	}
}
