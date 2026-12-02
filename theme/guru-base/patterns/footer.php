<?php
/**
 * Title: Site footer (follows Theme Guru setting)
 * Slug: guru-base/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 *
 * @package guru-base
 */

$guru_base_variant = guru_base_part_variant( 'footer' );
require get_template_directory() . '/patterns/footer-' . $guru_base_variant . '.php';
