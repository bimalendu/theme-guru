<?php
/**
 * Title: Site header (follows Theme Guru setting)
 * Slug: guru-base/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 *
 * @package guru-base
 */

$guru_base_variant = guru_base_part_variant( 'header' );
require get_template_directory() . '/patterns/header-' . $guru_base_variant . '.php';
