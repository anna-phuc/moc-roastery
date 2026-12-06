<?php
/**
 * Pattern moc/home-hero: eyebrow, H1, lead, two buttons, three facts, photo (LCP image).
 *
 * The third fact prints the free shipping minimum of WooCommerce with [moc_free_shipping_threshold].
 * "moc-has-arrow" on a button adds the arrow icon; the list "hero__facts" gets the flame / truck / leaf icons
 * (moc-child/inc/blocks.php).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

$moc_core_img  = moc_core_pattern_image( 'hero-pour-over', 'full' );
$moc_core_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>
<!-- wp:group {"tagName":"section","className":"hero"} -->
<section class="wp-block-group hero"><!-- wp:group {"className":"hero__grid"} -->
<div class="wp-block-group hero__grid"><!-- wp:group {"className":"hero__copy"} -->
<div class="wp-block-group hero__copy"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow"><?php esc_html_e( 'Small-batch coffee from Da Lat', 'moc' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading" id="hero-h"><?php esc_html_e( 'Roasted slow. Poured with care.', 'moc' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"lead"} -->
<p class="lead"><?php esc_html_e( 'Specialty beans bought straight from highland farms, roasted in small batches every week and shipped within two days of the roast.', 'moc' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"btn-row"} -->
<div class="wp-block-buttons btn-row"><!-- wp:button {"className":"btn--primary moc-has-arrow"} -->
<div class="wp-block-button btn--primary moc-has-arrow"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $moc_core_shop ); ?>"><?php esc_html_e( 'Shop now', 'moc' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"btn--secondary"} -->
<div class="wp-block-button btn--secondary"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/our-story/' ) ); ?>"><?php esc_html_e( 'Read our story', 'moc' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:list {"className":"hero__facts"} -->
<ul class="wp-block-list hero__facts"><!-- wp:list-item -->
<li><?php esc_html_e( 'Roasted to order, never from a shelf', 'moc' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Free shipping on orders over [moc_free_shipping_threshold]', 'moc' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Bought directly from the farms we visit', 'moc' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->

<?php echo moc_core_pattern_image_block( $moc_core_img, 'full', 'hero__media' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup escaped in moc_core_pattern_image_block(). ?></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
