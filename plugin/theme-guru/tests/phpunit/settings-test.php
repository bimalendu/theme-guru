<?php
/**
 * Settings schema and sanitisation.
 *
 * @package ThemeGuru
 */

use ThemeGuru\Settings;
use ThemeGuru\Color;

/**
 * @covers \ThemeGuru\Settings
 */
class Settings_Test extends Theme_Guru_TestCase {

	public function test_defaults_are_complete_and_valid() {
		$defaults = Settings::defaults();
		$this->assertSame( '#1d4ed8', $defaults['colors']['primary'] );
		$this->assertSame( 'modern', $defaults['fonts']['pairing'] );
		$this->assertSame( 'classic', $defaults['header']['variant'] );
		$this->assertSame( $defaults, Settings::sanitize( $defaults ), 'Defaults survive sanitisation unchanged.' );
	}

	public function test_invalid_values_fall_back() {
		$clean = Settings::sanitize(
			array(
				'colors' => array(
					'primary'    => 'red; background:url(x)',
					'background' => '#ABC',
				),
				'fonts'  => array( 'pairing' => 'comic-sans' ),
				'layout' => array(
					'content_width' => 99999,
					'roundness'     => array( 'nested' ),
				),
				'header' => array( 'variant' => '<script>' ),
			)
		);
		$this->assertSame( '#1d4ed8', $clean['colors']['primary'] );
		$this->assertSame( '#aabbcc', $clean['colors']['background'], 'Short hex is expanded and lower-cased.' );
		$this->assertSame( 'modern', $clean['fonts']['pairing'] );
		$this->assertSame( 1000, $clean['layout']['content_width'], 'Numbers are clamped.' );
		$this->assertSame( 'soft', $clean['layout']['roundness'] );
		$this->assertSame( 'classic', $clean['header']['variant'] );
	}

	public function test_unknown_keys_are_dropped() {
		$clean = Settings::sanitize(
			array(
				'evil'   => 'x',
				'colors' => array( 'extra' => '#000000' ),
			)
		);
		$this->assertArrayNotHasKey( 'evil', $clean );
		$this->assertArrayNotHasKey( 'extra', $clean['colors'] );
	}

	public function test_wide_width_never_narrower_than_content() {
		$clean = Settings::sanitize(
			array(
				'layout' => array(
					'content_width' => 1000,
					'wide_width'    => 900,
				),
			)
		);
		$this->assertSame( 1000, $clean['layout']['wide_width'] );
	}

	public function test_urls_text_and_email() {
		$clean = Settings::sanitize(
			array(
				'header'  => array(
					'button_url'   => '/contact/',
					'button_label' => '<b>Book</b> now',
				),
				'footer'  => array( 'cta_url' => 'javascript:alert(1)' ),
				'social'  => array( 'instagram' => 'instagram.com/me' ),
				'contact' => array( 'email' => 'not-an-email' ),
			)
		);
		$this->assertSame( home_url( '/contact/' ), $clean['header']['button_url'] );
		$this->assertSame( 'Book now', $clean['header']['button_label'] );
		$this->assertSame( '', $clean['footer']['cta_url'], 'Dangerous URL schemes are rejected.' );
		$this->assertSame( 'https://instagram.com/me', $clean['social']['instagram'] );
		$this->assertSame( '', $clean['contact']['email'] );
	}

	public function test_update_merges_with_saved_and_fires_action() {
		Settings::update( array( 'colors' => array( 'primary' => '#ff0000' ) ) );
		$fired = 0;
		add_action(
			'theme_guru_settings_updated',
			static function () use ( &$fired ) {
				$fired++;
			}
		);
		$saved = Settings::update( array( 'fonts' => array( 'pairing' => 'classic' ) ) );
		$this->assertSame( '#ff0000', $saved['colors']['primary'], 'Earlier changes are kept.' );
		$this->assertSame( 'classic', $saved['fonts']['pairing'] );
		$this->assertSame( 1, $fired );
	}

	public function test_reset() {
		Settings::update( array( 'colors' => array( 'primary' => '#ff0000' ) ) );
		$this->assertSame( Settings::defaults(), Settings::reset() );
	}

	public function test_color_helpers() {
		$this->assertEqualsWithDelta( 21, Color::contrast( '#000000', '#ffffff' ), 0.01 );
		$this->assertSame( '#ffffff', Color::readable_on( '#1d4ed8' ) );
		$this->assertSame( '#111111', Color::readable_on( '#facc15' ) );
		$this->assertSame( '#808080', Color::mix( '#000000', '#ffffff', 0.5 ) );
		$palette = Color::derive_palette( Settings::defaults()['colors'] );
		$this->assertSame( array( 'background', 'foreground', 'primary', 'on-primary', 'accent', 'surface', 'border', 'muted' ), array_keys( $palette ) );
	}
}
