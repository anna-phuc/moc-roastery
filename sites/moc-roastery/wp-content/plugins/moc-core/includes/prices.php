<?php
/**
 * Price display rules of the shop.
 *
 * - Variable coffees show "From $18.00" (lowest variation price) instead of a range.
 * - The Pour-over Gift Combo (grouped) shows the total of its items ($24 + $42 + $12 = $78)
 *   instead of WooCommerce's "$12.00 – $42.00" range (PLAN section 7: "total of the children").
 * - "Price: high to low" sorts by the lowest price, the one the cards show as "From $X" (LAY-031).
 * - Product JSON-LD: an AggregateOffer (variable product) also gets `price` = its lowPrice.
 *   AggregateOffer is a schema.org Offer, so `price` is a valid property; it lets simple
 *   consumers that only read `offers.price` see the "from" price.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * "From $X" for variable products whose variations have different prices.
 *
 * @param string     $price   Price HTML from WooCommerce.
 * @param WC_Product $product Variable product.
 * @return string
 */
function moc_core_variable_price_html( $price, $product ) {
	if ( ! $product instanceof WC_Product_Variable || $product->is_on_sale() ) {
		return $price;
	}
	$min = $product->get_variation_price( 'min', true );
	$max = $product->get_variation_price( 'max', true );
	if ( '' === $min || $min === $max ) {
		return $price;
	}
	return '<small class="moc-price-from">' . esc_html__( 'From', 'moc' ) . '</small> ' . wc_price( $min ) . $product->get_price_suffix();
}
add_filter( 'woocommerce_variable_price_html', 'moc_core_variable_price_html', 10, 2 );

/**
 * Grouped product: total of the visible child products.
 *
 * @param string     $price        Price HTML from WooCommerce (a range).
 * @param WC_Product $product      Grouped product.
 * @param array      $child_prices Prices of the visible children (display prices).
 * @return string
 */
function moc_core_grouped_price_html( $price, $product, $child_prices = array() ) {
	if ( ! is_array( $child_prices ) || ! $child_prices ) {
		return $price;
	}
	$total = array_sum( array_map( 'floatval', $child_prices ) );
	return wc_price( $total ) . $product->get_price_suffix();
}
add_filter( 'woocommerce_grouped_price_html', 'moc_core_grouped_price_html', 10, 3 );

/**
 * JSON-LD: give an AggregateOffer a `price` (its lowest price).
 *
 * @param array $offer Offer markup.
 * @return array
 */
function moc_core_structured_offer( $offer ) {
	if ( is_array( $offer ) && isset( $offer['@type'], $offer['lowPrice'] ) && 'AggregateOffer' === $offer['@type'] && ! isset( $offer['price'] ) ) {
		$offer['price'] = $offer['lowPrice'];
	}
	return $offer;
}
add_filter( 'woocommerce_structured_data_product_offer', 'moc_core_structured_offer' );

/**
 * "Price: high to low" (LAY-031): WooCommerce orders by the highest variation price, while the cards show
 * "From <lowest price>" – a "From $14" coffee came before a $42 kettle. Order by the lowest price instead,
 * so the list follows the prices people see. Runs after WooCommerce's own clause (priority 10) and only
 * rewrites that exact ORDER BY; "low to high" already uses the lowest price.
 *
 * @param array $clauses Query clauses.
 * @return array
 */
function moc_core_price_desc_by_shown_price( $clauses ) {
	if ( is_array( $clauses ) && isset( $clauses['orderby'] ) && is_string( $clauses['orderby'] ) && false !== strpos( $clauses['orderby'], 'wc_product_meta_lookup.max_price DESC' ) ) {
		$clauses['orderby'] = str_replace( 'wc_product_meta_lookup.max_price DESC', 'wc_product_meta_lookup.min_price DESC', $clauses['orderby'] );
	}
	return $clauses;
}
add_filter( 'posts_clauses', 'moc_core_price_desc_by_shown_price', 20 );
