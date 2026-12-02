<?php
/**
 * Small colour helpers (mirrors src/utils/color.js so PHP and the preview agree).
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Colour maths.
 */
class Color {

	/**
	 * Normalise to a 6-digit lowercase hex colour, or null when invalid.
	 *
	 * @param mixed $value Raw value.
	 * @return string|null
	 */
	public static function normalize( $value ) {
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = strtolower( trim( $value ) );
		if ( preg_match( '/^#([0-9a-f]{3})$/', $value, $m ) ) {
			$value = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
		}
		return preg_match( '/^#[0-9a-f]{6}$/', $value ) ? $value : null;
	}

	/**
	 * Hex to [r, g, b].
	 *
	 * @param string $hex Hex colour.
	 * @return int[]
	 */
	public static function to_rgb( $hex ) {
		$hex = self::normalize( $hex ) ?? '#000000';
		return array(
			hexdec( substr( $hex, 1, 2 ) ),
			hexdec( substr( $hex, 3, 2 ) ),
			hexdec( substr( $hex, 5, 2 ) ),
		);
	}

	/**
	 * Mix two colours. $amount = 0 returns $a, 1 returns $b.
	 *
	 * @param string $a      First colour.
	 * @param string $b      Second colour.
	 * @param float  $amount Weight of $b.
	 * @return string
	 */
	public static function mix( $a, $b, $amount ) {
		$ca  = self::to_rgb( $a );
		$cb  = self::to_rgb( $b );
		$out = '#';
		for ( $i = 0; $i < 3; $i++ ) {
			$out .= sprintf( '%02x', (int) round( $ca[ $i ] + ( $cb[ $i ] - $ca[ $i ] ) * $amount ) );
		}
		return $out;
	}

	/**
	 * WCAG relative luminance.
	 *
	 * @param string $hex Colour.
	 * @return float
	 */
	public static function luminance( $hex ) {
		$lum = 0.0;
		foreach ( self::to_rgb( $hex ) as $i => $channel ) {
			$c    = $channel / 255;
			$c    = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			$lum += array( 0.2126, 0.7152, 0.0722 )[ $i ] * $c;
		}
		return $lum;
	}

	/**
	 * WCAG contrast ratio (1 - 21).
	 *
	 * @param string $a Colour.
	 * @param string $b Colour.
	 * @return float
	 */
	public static function contrast( $a, $b ) {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Best readable text colour on top of $background.
	 *
	 * @param string $background Colour.
	 * @return string
	 */
	public static function readable_on( $background ) {
		return self::contrast( $background, '#ffffff' ) >= self::contrast( $background, '#111111' ) ? '#ffffff' : '#111111';
	}

	/**
	 * Expand the four user-picked colours into the full theme palette.
	 *
	 * @param array $colors background, foreground, primary, accent.
	 * @return array slug => hex
	 */
	public static function derive_palette( array $colors ) {
		$bg = $colors['background'];
		$fg = $colors['foreground'];
		return array(
			'background' => $bg,
			'foreground' => $fg,
			'primary'    => $colors['primary'],
			'on-primary' => self::readable_on( $colors['primary'] ),
			'accent'     => $colors['accent'],
			'surface'    => self::mix( $bg, $fg, 0.05 ),
			'border'     => self::mix( $bg, $fg, 0.15 ),
			'muted'      => self::mix( $fg, $bg, 0.35 ),
		);
	}
}
