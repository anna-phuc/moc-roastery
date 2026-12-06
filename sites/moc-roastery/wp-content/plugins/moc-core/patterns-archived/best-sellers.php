<?php
/**
 * Pattern moc/best-sellers: section heading, "View all coffee" link and [moc_best_sellers limit="4"].
 *
 * The paragraph "link-arrow" (a single link) is printed as the theme's arrow link (moc-child/inc/blocks.php).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

$moc_core_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>
<!-- wp:group {"tagName":"section","className":"section home-best"} -->
<section class="wp-block-group section home-best"><!-- wp:group {"className":"wrap"} -->
<div class="wp-block-group wrap"><!-- wp:group {"className":"section-head moc-reveal"} -->
<div class="wp-block-group section-head moc-reveal"><!-- wp:group {"className":"section-head__title"} -->
<div class="wp-block-group section-head__title"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow"><?php esc_html_e( 'Customer favorites', 'moc' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading" id="best-h"><?php esc_html_e( 'Best sellers', 'moc' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:paragraph {"className":"link-arrow"} -->
<p class="link-arrow"><a href="<?php echo esc_url( $moc_core_shop ); ?>"><?php esc_html_e( 'View all coffee', 'moc' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:shortcode -->
[moc_best_sellers limit="4"]
<!-- /wp:shortcode --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
