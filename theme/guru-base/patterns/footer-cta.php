<?php
/**
 * Title: Footer: Big call to action
 * Slug: guru-base/footer-cta
 * Categories: footer, call-to-action
 * Block Types: core/template-part/footer
 * Viewport Width: 1400
 *
 * @package guru-base
 */

$guru_base_details = guru_base_site_details();
$guru_base_cta     = wp_parse_args(
	$guru_base_details['cta'] ?? array(),
	array(
		'heading' => '',
		'text'    => '',
		'label'   => '',
		'url'     => '',
	)
);
?>
<!-- wp:group {"align":"full","backgroundColor":"primary","textColor":"on-primary","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-on-primary-color has-primary-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading {"textAlign":"center","level":2,"textColor":"on-primary","fontSize":"xx-large"} -->
<h2 class="wp-block-heading has-text-align-center has-on-primary-color has-text-color has-xx-large-font-size"><?php echo esc_html( $guru_base_cta['heading'] ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","fontSize":"large"} -->
<p class="has-text-align-center has-large-font-size"><?php echo esc_html( $guru_base_cta['text'] ); ?></p>
<!-- /wp:paragraph -->

<?php echo guru_base_button_markup( $guru_base_cta['label'], $guru_base_cta['url'], true, 'center' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide"><!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">© <?php echo esc_html( gmdate( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?><?php echo $guru_base_details['footer_note'] ? ' · ' . esc_html( $guru_base_details['footer_note'] ) : ''; ?></p>
<!-- /wp:paragraph -->

<?php echo guru_base_social_markup( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

<!-- wp:navigation {"overlayMenu":"never","overlayBackgroundColor":"background","overlayTextColor":"foreground","fontSize":"small","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
