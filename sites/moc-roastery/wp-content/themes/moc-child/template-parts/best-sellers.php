<?php
/**
 * Home: four best sellers. Uses [moc_best_sellers] (moc-core, T10) when it exists; until then
 * WooCommerce's [products] shortcode ordered by popularity (total_sales) gives the same ranking.
 *
 * NOT LOADED since moc-child 0.9.0 (QC-BACKEND BE-MOC-01): the home page is the content of Pages › Home, built
 * from the moc-core block patterns (moc-core/patterns/). Kept for reference only; safe to remove.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

$moc_child_shortcode = shortcode_exists( 'moc_best_sellers' ) ? '[moc_best_sellers limit="4"]' : '[products limit="4" columns="4" orderby="popularity"]';
$moc_child_shop_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<section class="section home-best" aria-labelledby="best-h">
	<div class="wrap">
		<div class="section-head moc-reveal">
			<div>
				<span class="eyebrow"><?php esc_html_e( 'Customer favorites', 'moc' ); ?></span>
				<h2 id="best-h"><?php esc_html_e( 'Best sellers', 'moc' ); ?></h2>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( $moc_child_shop_url ); ?>"><?php esc_html_e( 'View all coffee', 'moc' ); ?> <?php moc_child_the_icon( 'arrow-right', 'icon--sm' ); ?></a>
		</div>
		<?php echo do_shortcode( $moc_child_shortcode ); ?>
	</div>
</section>
