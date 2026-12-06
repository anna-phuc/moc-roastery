<?php
/**
 * Product card (loop) display: roast label, flavor notes, "Sold out" badge, button texts.
 * Used by woocommerce/content-product.php (Shop, categories, best sellers, related products).
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Term names of a product attribute taxonomy, in the attribute's own order.
 *
 * @param WC_Product $product  Product.
 * @param string     $taxonomy Taxonomy, e.g. "pa_roast".
 * @param int        $limit    Maximum number of terms (0 = all).
 * @return WP_Term[]
 */
function moc_child_product_terms( $product, $taxonomy, $limit = 0 ) {
	if ( ! $product instanceof WC_Product || ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms = wc_get_product_terms( $product->get_id(), $taxonomy, array( 'fields' => 'all' ) );
	$terms = is_array( $terms ) ? array_values( array_filter( $terms, fn( $t ) => $t instanceof WP_Term ) ) : array();
	return $limit > 0 ? array_slice( $terms, 0, $limit ) : $terms;
}

/**
 * "Light roast" label with a colour dot (the text carries the meaning, not only the colour).
 *
 * @param WC_Product $product Product.
 * @return void
 */
function moc_child_loop_roast_label( $product ) {
	$terms = moc_child_product_terms( $product, 'pa_roast', 1 );
	if ( ! $terms ) {
		return;
	}
	$term = $terms[0];
	printf(
		'<span class="moc-roast-label roast roast--%1$s" data-roast="%2$s">%3$s</span>',
		esc_attr( sanitize_html_class( $term->slug ) ),
		esc_attr( $term->name ),
		/* translators: %s: roast level, e.g. Light. */
		esc_html( sprintf( __( '%s roast', 'moc' ), $term->name ) )
	);
}

/**
 * Up to three flavor notes, "Honey · Citrus · Stone fruit".
 *
 * @param WC_Product $product Product.
 * @return void
 */
function moc_child_loop_flavor_notes( $product ) {
	$terms = moc_child_product_terms( $product, 'pa_flavor-notes', 3 );
	if ( ! $terms ) {
		return;
	}
	printf(
		'<span class="moc-flavor-notes flavor">%s</span>',
		esc_html( implode( ' · ', wp_list_pluck( $terms, 'name' ) ) )
	);
}

/**
 * "Sold out" badge for products that are out of stock at product level.
 *
 * @param WC_Product $product Product.
 * @return void
 */
function moc_child_loop_stock_badge( $product ) {
	if ( $product instanceof WC_Product && ! $product->is_type( 'variable' ) && ! $product->is_type( 'grouped' ) && ! $product->is_in_stock() ) {
		echo '<span class="badge badge--out">' . esc_html__( 'Sold out', 'moc' ) . '</span>';
	}
}

/**
 * Loop button texts (design DR-01): "View options" (variable), "View combo" (grouped).
 *
 * @param string     $text    Button text.
 * @param WC_Product $product Product.
 * @return string
 */
function moc_child_add_to_cart_text( $text, $product = null ) {
	if ( ! $product instanceof WC_Product ) {
		return $text;
	}
	if ( $product->is_type( 'variable' ) && $product->is_purchasable() ) {
		return __( 'View options', 'moc' );
	}
	if ( $product->is_type( 'grouped' ) ) {
		return __( 'View combo', 'moc' );
	}
	return $text;
}
add_filter( 'woocommerce_product_add_to_cart_text', 'moc_child_add_to_cart_text', 10, 2 );

/**
 * Accessible name of the loop button, matching the visible text.
 *
 * @param string     $description Description (aria-label).
 * @param WC_Product $product     Product.
 * @return string
 */
function moc_child_add_to_cart_description( $description, $product = null ) {
	if ( ! $product instanceof WC_Product ) {
		return $description;
	}
	if ( $product->is_type( 'variable' ) && $product->is_purchasable() ) {
		/* translators: %s: product name. */
		return sprintf( __( 'View options for “%s”', 'moc' ), $product->get_name() );
	}
	if ( $product->is_type( 'grouped' ) ) {
		/* translators: %s: product name. */
		return sprintf( __( 'View the products in “%s”', 'moc' ), $product->get_name() );
	}
	return $description;
}
add_filter( 'woocommerce_product_add_to_cart_description', 'moc_child_add_to_cart_description', 10, 2 );
