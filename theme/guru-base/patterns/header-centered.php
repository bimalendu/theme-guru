<?php
/**
 * Title: Header: Centred (logo and title in the middle, menu below)
 * Slug: guru-base/header-centered
 * Categories: header
 * Block Types: core/template-part/header
 * Viewport Width: 1400
 *
 * @package guru-base
 */

$guru_base_details = guru_base_site_details();
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|30"},"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--30)"><!-- wp:site-logo {"width":64,"shouldSyncIcon":false,"align":"center"} /-->

<!-- wp:site-title {"level":0,"textAlign":"center","fontSize":"x-large"} /-->

<!-- wp:site-tagline {"textAlign":"center"} /-->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"center"}} -->
<div class="wp-block-group"><!-- wp:navigation {"overlayBackgroundColor":"background","overlayTextColor":"foreground","layout":{"type":"flex","justifyContent":"center","flexWrap":"wrap"}} /-->

<?php echo guru_base_button_markup( $guru_base_details['header_button']['label'] ?? '', $guru_base_details['header_button']['url'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
