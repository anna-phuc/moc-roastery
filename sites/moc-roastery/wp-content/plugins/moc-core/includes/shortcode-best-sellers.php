<?php
/**
 * [moc_best_sellers limit="4"] – best-selling products as normal WooCommerce loop cards.
 *
 * Ranked by WooCommerce's `total_sales` meta (the seed sets fixed values so the order is
 * stable), published and catalogue-visible products only. Cards come from
 * wc_get_template_part( 'content', 'product' ), so they look exactly like the Shop.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Clamp the `limit` attribute to an integer 1–12 (anything else falls back to 4).
 *
 * @param mixed $value Raw attribute value.
 * @return int
 */
function moc_core_best_sellers_limit( $value ) {
	$limit = ( is_scalar( $value ) && is_numeric( $value ) ) ? (int) $value : 0;
	if ( $limit < 1 ) {
		return 4;
	}
	return min( 12, $limit );
}

/**
 * Render the shortcode.
 *
 * @param array|string $atts Shortcode attributes ('' when none).
 * @return string
 */
function moc_core_best_sellers_shortcode( $atts ) {
	if ( ! function_exists( 'wc_get_template_part' ) ) {
		return '';
	}
	$atts  = shortcode_atts( array( 'limit' => 4 ), is_array( $atts ) ? $atts : array(), 'moc_best_sellers' );
	$limit = moc_core_best_sellers_limit( $atts['limit'] );

	$query = new WP_Query(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'meta_key'            => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small catalogue, one query per page.
			'orderby'             => array(
				'meta_value_num' => 'DESC',
				'ID'             => 'ASC',
			),
			'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- excludes products hidden from the catalogue.
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-catalog' ),
					'operator' => 'NOT IN',
				),
			),
		)
	);

	if ( ! $query->have_posts() ) {
		return '';
	}

	wc_setup_loop(
		array(
			'name'         => 'moc_best_sellers',
			'columns'      => min( 4, $limit ),
			'is_shortcode' => true,
			'total'        => $query->post_count,
		)
	);

	ob_start();
	echo '<div class="woocommerce moc-best-sellers">';
	woocommerce_product_loop_start();
	while ( $query->have_posts() ) {
		$query->the_post();
		wc_get_template_part( 'content', 'product' );
	}
	woocommerce_product_loop_end();
	echo '</div>';

	wp_reset_postdata();
	wc_reset_loop();

	return (string) ob_get_clean();
}
add_shortcode( 'moc_best_sellers', 'moc_core_best_sellers_shortcode' );
