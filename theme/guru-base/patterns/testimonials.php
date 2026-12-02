<?php
/**
 * Title: Testimonials: three quotes
 * Slug: guru-base/testimonials
 * Categories: guru-base, testimonials
 * Viewport Width: 1400
 *
 * @package guru-base
 */

?>
<!-- wp:group {"align":"full","backgroundColor":"surface","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-surface-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:group {"layout":{"type":"constrained","contentSize":"640px"}} -->
<div class="wp-block-group"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center"><?php esc_html_e( 'What our customers say', 'guru-base' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","textColor":"muted"} -->
<p class="has-text-align-center has-muted-color has-text-color"><?php esc_html_e( 'Real words from real people build trust.', 'guru-base' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:spacer {"height":"var:preset|spacing|40"} -->
<div style="height:var(--wp--preset--spacing--40)" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"className":"is-style-guru-card"} -->
<div class="wp-block-column is-style-guru-card"><!-- wp:quote -->
<blockquote class="wp-block-quote"><!-- wp:paragraph -->
<p><?php esc_html_e( 'Wonderful service from start to finish. I would recommend them to anyone.', 'guru-base' ); ?></p>
<!-- /wp:paragraph --><cite><?php esc_html_e( 'Alex, customer', 'guru-base' ); ?></cite></blockquote>
<!-- /wp:quote --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"is-style-guru-card"} -->
<div class="wp-block-column is-style-guru-card"><!-- wp:quote -->
<blockquote class="wp-block-quote"><!-- wp:paragraph -->
<p><?php esc_html_e( 'Friendly, professional and fast. Exactly what we needed.', 'guru-base' ); ?></p>
<!-- /wp:paragraph --><cite><?php esc_html_e( 'Sam, small business owner', 'guru-base' ); ?></cite></blockquote>
<!-- /wp:quote --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"is-style-guru-card"} -->
<div class="wp-block-column is-style-guru-card"><!-- wp:quote -->
<blockquote class="wp-block-quote"><!-- wp:paragraph -->
<p><?php esc_html_e( 'The best decision we made this year. Thank you!', 'guru-base' ); ?></p>
<!-- /wp:paragraph --><cite><?php esc_html_e( 'Jordan, happy client', 'guru-base' ); ?></cite></blockquote>
<!-- /wp:quote --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
