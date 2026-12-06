<?php
/**
 * Pattern moc/story: photo beside "How we roast" text and a button (the photo is an Image block – replace it
 * in the editor).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

$moc_core_img = moc_core_pattern_image( 'roasting-beans-scoop', 'large' );
?>
<!-- wp:group {"tagName":"section","className":"section section--alt"} -->
<section class="wp-block-group section section--alt"><!-- wp:group {"className":"wrap split"} -->
<div class="wp-block-group wrap split"><?php echo moc_core_pattern_image_block( $moc_core_img, 'large', 'split__img moc-reveal' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup escaped in moc_core_pattern_image_block(). ?>

<!-- wp:group {"className":"moc-reveal moc-i-1"} -->
<div class="wp-block-group moc-reveal moc-i-1"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow"><?php esc_html_e( 'How we roast', 'moc' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading" id="story-h"><?php esc_html_e( 'Twelve kilos at a time, by sound and smell.', 'moc' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"lead"} -->
<p class="lead"><?php esc_html_e( 'Every batch is small enough to watch. We roast on Tuesdays and Fridays, rest the beans for three days, and ship the same week, so what reaches your kitchen is still waking up.', 'moc' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Our beans come from growers in Da Lat, Buon Ma Thuot, Son La and Khe Sanh whom we pay above the going rate, and whose region is printed on every bag.', 'moc' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"moc-buttons-inline"} -->
<div class="wp-block-buttons moc-buttons-inline"><!-- wp:button {"className":"btn--secondary"} -->
<div class="wp-block-button btn--secondary"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/our-story/' ) ); ?>"><?php esc_html_e( 'Read our story', 'moc' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
