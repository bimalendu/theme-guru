<?php
/**
 * Title: Footer: Simple (one line)
 * Slug: guru-base/footer-simple
 * Categories: footer
 * Block Types: core/template-part/footer
 * Viewport Width: 1400
 *
 * @package guru-base
 */

$guru_base_details = guru_base_site_details();
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}},"border":{"top":{"color":"var:preset|color|border","style":"solid","width":"1px"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="border-top-color:var(--wp--preset--color--border);border-top-style:solid;border-top-width:1px;padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide"><!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">© <?php echo esc_html( gmdate( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?><?php echo $guru_base_details['footer_note'] ? ' · ' . esc_html( $guru_base_details['footer_note'] ) : ''; ?></p>
<!-- /wp:paragraph -->

<?php echo guru_base_social_markup( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

<!-- wp:navigation {"overlayMenu":"never","overlayBackgroundColor":"background","overlayTextColor":"foreground","fontSize":"small","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
