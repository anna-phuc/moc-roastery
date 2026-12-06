<?php
/**
 * Pattern moc/newsletter-band: photo band (the Image block with class "moc-parallax__bg" is the decorative
 * background – replace it in the editor), heading, text and [moc_newsletter_form]. The section anchor
 * "newsletter" keeps links to /#newsletter working.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

$moc_core_img        = moc_core_pattern_image( 'beans-closeup', 'large' );
$moc_core_img['alt'] = '';
?>
<!-- wp:group {"tagName":"section","className":"moc-parallax band"} -->
<section class="wp-block-group moc-parallax band" id="newsletter"><?php echo moc_core_pattern_image_block( $moc_core_img, 'large', 'moc-parallax__bg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup escaped in moc_core_pattern_image_block(). ?>

<!-- wp:group {"className":"wrap band__inner"} -->
<div class="wp-block-group wrap band__inner"><!-- wp:group {"className":"moc-reveal"} -->
<div class="wp-block-group moc-reveal"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow"><?php esc_html_e( 'The Moc letter', 'moc' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading" id="nl-h"><?php esc_html_e( 'Fresh roast dates, brew notes, first pick of new lots.', 'moc' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'A short note when a new harvest lands. No noise.', 'moc' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"moc-reveal moc-i-1"} -->
<div class="wp-block-group moc-reveal moc-i-1"><!-- wp:shortcode -->
[moc_newsletter_form]
<!-- /wp:shortcode --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
