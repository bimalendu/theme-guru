<?php
/**
 * Export: design settings as JSON, or the whole design as a standalone theme zip
 * that works without the plugin.
 *
 * @package ThemeGuru
 */

namespace ThemeGuru;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exporter.
 */
class Exporter {

	const TEXT_EXTENSIONS = array( 'php', 'html', 'json', 'css', 'txt', 'md' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_theme_guru_export_theme', array( __CLASS__, 'handle_export_theme' ) );
		add_action( 'admin_post_theme_guru_download_base', array( Theme_Installer::class, 'download' ) );
	}

	/**
	 * Settings export payload.
	 *
	 * @return array
	 */
	public static function settings_payload() {
		return array(
			'plugin'      => 'theme-guru',
			'version'     => Settings::VERSION,
			'exported_at' => gmdate( 'c' ),
			'site'        => home_url(),
			'settings'    => Settings::get_saved(),
		);
	}

	/**
	 * Theme folder to export from.
	 *
	 * @return string|null
	 */
	private static function source_dir() {
		if ( Theme_Json::applies() ) {
			return get_template_directory();
		}
		$theme = wp_get_theme( THEME_GURU_THEME_SLUG );
		if ( $theme->exists() ) {
			return $theme->get_stylesheet_directory();
		}
		return is_dir( Theme_Installer::bundled_path() ) ? Theme_Installer::bundled_path() : null;
	}

	/**
	 * Build the file list for a standalone theme.
	 *
	 * @param string $name Theme name chosen by the user.
	 * @return array|\WP_Error [ 'slug' => string, 'files' => [ relative path => [ 'path' => abs ] | [ 'content' => string ] ] ]
	 */
	public static function build_theme_files( $name ) {
		$name = trim( sanitize_text_field( $name ) );
		if ( '' === $name ) {
			$name = get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) . ' Theme' : 'My Theme';
		}
		$slug = sanitize_title( $name );
		if ( '' === $slug || THEME_GURU_THEME_SLUG === $slug ) {
			return new \WP_Error( 'theme_guru_bad_name', __( 'Please choose a different name for your theme.', 'theme-guru' ), array( 'status' => 400 ) );
		}
		$source = self::source_dir();
		if ( ! $source ) {
			return new \WP_Error( 'theme_guru_missing', __( 'The Guru Base theme could not be found.', 'theme-guru' ), array( 'status' => 500 ) );
		}

		$prefix   = str_replace( '-', '_', $slug );
		$settings = Settings::get_saved();
		$pairing  = Presets::pairing( $settings['fonts']['pairing'] ) ?? Presets::pairing( 'modern' );
		$fonts    = array_unique( array( $pairing['heading'], $pairing['body'] ) );
		$replace  = array(
			THEME_GURU_THEME_SLUG                          => $slug,
			str_replace( '-', '_', THEME_GURU_THEME_SLUG ) => $prefix,
			'Guru Base'                                    => $name,
		);

		$files    = array();
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $source, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( ! $file->isFile() ) {
				continue;
			}
			$relative = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $source ) ) ), '/' );
			if ( '.' === $relative[0] || 'inc/baked-settings.php' === $relative ) {
				continue;
			}
			// Only ship the two fonts in use.
			if ( preg_match( '#^assets/fonts/([^/]+)/#', $relative, $m ) && ! in_array( $m[1], $fonts, true ) ) {
				continue;
			}
			$ext = strtolower( $file->getExtension() );
			if ( in_array( $ext, self::TEXT_EXTENSIONS, true ) ) {
				$files[ $relative ] = array( 'content' => strtr( (string) file_get_contents( $file->getPathname() ), $replace ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			} else {
				$files[ $relative ] = array( 'path' => $file->getPathname() );
			}
		}

		// style.css header.
		$css                           = $files['style.css']['content'] ?? '';
		$css                           = preg_replace( '/^Description:.*$/m', 'Description: ' . $name . ', a custom theme designed with Theme Guru.', $css );
		$css                           = preg_replace( '/^Author:.*$/m', 'Author: ' . get_bloginfo( 'name' ), $css );
		$css                           = preg_replace( '/^Theme URI:.*$/m', 'Theme URI: ' . home_url(), $css );
		$files['style.css']['content'] = $css;

		// Site Editor customisations made while Guru Base was active.
		$extra_parts = array();
		if ( Theme_Json::applies() ) {
			foreach ( array(
				'wp_template'      => 'templates',
				'wp_template_part' => 'parts',
			) as $type => $dir ) {
				foreach ( get_block_templates( array(), $type ) as $template ) {
					if ( 'custom' !== $template->source || get_stylesheet() !== $template->theme ) {
						continue;
					}
					$files[ $dir . '/' . $template->slug . '.html' ] = array( 'content' => strtr( $template->content, $replace ) );
					if ( 'wp_template_part' === $type && ! in_array( $template->slug, array( 'header', 'footer' ), true ) ) {
						$extra_parts[] = array(
							'name'  => $template->slug,
							'title' => $template->title,
							'area'  => $template->area,
						);
					}
				}
			}
		}

		$files['theme.json']             = array( 'content' => self::baked_theme_json( $source, $settings, $extra_parts, $replace ) );
		$files['inc/baked-settings.php'] = array( 'content' => self::baked_settings_php( $settings, $prefix ) );

		return array(
			'slug'  => $slug,
			'name'  => $name,
			'files' => $files,
		);
	}

	/**
	 * Theme.json with the design (and Site Editor style changes) built in.
	 *
	 * @param string $source      Theme dir.
	 * @param array  $settings    Settings.
	 * @param array  $extra_parts Additional template parts.
	 * @param array  $replace     String replacements.
	 * @return string
	 */
	public static function baked_theme_json( $source, array $settings, array $extra_parts, array $replace ) {
		$base = json_decode( (string) file_get_contents( $source . '/theme.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$json = new \WP_Theme_JSON( is_array( $base ) ? $base : array(), 'theme' );
		$json->merge( new \WP_Theme_JSON( Theme_Json::build( $settings ), 'theme' ) );
		if ( Theme_Json::applies() && Overrides::has_custom_styles() ) {
			$json->merge( \WP_Theme_JSON_Resolver::get_user_data() );
		}
		$data = $json->get_data();
		if ( $extra_parts ) {
			$data['templateParts'] = array_merge( $data['templateParts'] ?? array(), $extra_parts );
		}
		$data = array_merge( array( '$schema' => 'https://schemas.wp.org/trunk/theme.json' ), $data );
		return strtr( wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), $replace ) . "\n";
	}

	/**
	 * PHP file that hard-codes header/footer choices and business details.
	 *
	 * @param array  $settings Settings.
	 * @param string $prefix   Function prefix of the exported theme.
	 * @return string
	 */
	public static function baked_settings_php( array $settings, $prefix ) {
		$details = Header_Footer::site_details( array( 'cta' => array() ), $settings );
		$export  = var_export( $details, true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
		$header  = var_export( $settings['header']['variant'], true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
		$footer  = var_export( $settings['footer']['variant'], true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
		$date    = gmdate( 'Y-m-d' );

		$php = <<<PHP
<?php
/**
 * Design choices made in Theme Guru on {$date}.
 *
 * You can edit the values below: header layout (classic, centered, banner, minimal),
 * footer layout (simple, columns, cta) and your business details.
 *
 * @package {$prefix}
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( '{$prefix}_header_variant', static function () {
	return {$header};
} );

add_filter( '{$prefix}_footer_variant', static function () {
	return {$footer};
} );

add_filter( '{$prefix}_site_details', static function ( \$details ) {
	\$baked        = {$export};
	\$baked['cta'] = array_merge( isset( \$details['cta'] ) ? (array) \$details['cta'] : array(), \$baked['cta'] );
	return array_merge( \$details, \$baked );
} );

PHP;

		if ( ! empty( $settings['header']['sticky'] ) ) {
			$php .= <<<'PHP'
// Keep the header visible while scrolling.
add_filter( 'render_block_core/template-part', static function ( $content, $block ) {
	if ( 'header' !== ( $block['attrs']['slug'] ?? '' ) ) {
		return $content;
	}
	$tags = new WP_HTML_Tag_Processor( $content );
	if ( $tags->next_tag() ) {
		$tags->add_class( 'guru-sticky-header' );
		return $tags->get_updated_html();
	}
	return $content;
}, 10, 2 );

PHP;
		}
		return $php;
	}

	/**
	 * Write files into a zip in the temp folder.
	 *
	 * @param array  $files Relative path => [ 'path' ] | [ 'content' ].
	 * @param string $root  Folder name inside the zip.
	 * @return string|\WP_Error Zip path.
	 */
	public static function zip_files( array $files, $root ) {
		if ( ! class_exists( '\ZipArchive' ) ) {
			return new \WP_Error( 'theme_guru_no_zip', __( 'Your web host is missing the PHP Zip extension, so the theme cannot be packaged. Please ask your host to enable "ZipArchive".', 'theme-guru' ), array( 'status' => 500 ) );
		}
		$path = wp_tempnam( $root . '.zip' );
		$zip  = new \ZipArchive();
		if ( true !== $zip->open( $path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
			return new \WP_Error( 'theme_guru_zip_failed', __( 'Could not create the zip file.', 'theme-guru' ), array( 'status' => 500 ) );
		}
		ksort( $files );
		foreach ( $files as $relative => $file ) {
			$target = $root . '/' . $relative;
			if ( isset( $file['content'] ) ) {
				$zip->addFromString( $target, $file['content'] );
			} else {
				$zip->addFile( $file['path'], $target );
			}
		}
		$zip->close();
		return $path;
	}

	/**
	 * Zip a whole directory.
	 *
	 * @param string $dir  Directory.
	 * @param string $root Folder name inside the zip.
	 * @return string|\WP_Error
	 */
	public static function zip_directory( $dir, $root ) {
		if ( ! is_dir( $dir ) ) {
			return new \WP_Error( 'theme_guru_missing', __( 'Files not found.', 'theme-guru' ) );
		}
		$files    = array();
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( $file->isFile() ) {
				$relative           = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $dir ) ) ), '/' );
				$files[ $relative ] = array( 'path' => $file->getPathname() );
			}
		}
		return self::zip_files( $files, $root );
	}

	/**
	 * Send a zip to the browser and delete it.
	 *
	 * @param string $path     Zip path.
	 * @param string $filename Download name.
	 */
	public static function send_zip( $path, $filename ) {
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		wp_delete_file( $path );
		exit;
	}

	/**
	 * Admin-post handler: download the standalone theme.
	 */
	public static function handle_export_theme() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'theme-guru' ), 403 );
		}
		check_admin_referer( 'theme_guru_export_theme' );
		$name   = isset( $_POST['theme_name'] ) ? sanitize_text_field( wp_unslash( $_POST['theme_name'] ) ) : '';
		$result = self::build_theme_files( $name );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'back_link' => true ) );
		}
		$zip = self::zip_files( $result['files'], $result['slug'] );
		if ( is_wp_error( $zip ) ) {
			wp_die( esc_html( $zip->get_error_message() ), '', array( 'back_link' => true ) );
		}
		self::send_zip( $zip, $result['slug'] . '.zip' );
	}
}
