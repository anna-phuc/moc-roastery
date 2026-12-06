<?php
/**
 * Single product page display (T14, CR-01.8): summary order, roast label, flavor chips, perks,
 * option select boxes (selectWoo), related products.
 * The Brew guide tab and its meta live in moc-core.
 *
 * Summary order (design single-product.html): roast label, title, price, flavor chips,
 * variations + stock + quantity/add to cart, short description, perks, SKU/category.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Re-order the summary and drop Storefront's previous/next product arrows. Runs on `wp`
 * (after Storefront has added its hooks).
 *
 * @return void
 */
function moc_child_product_hooks() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 32 );
	add_action( 'woocommerce_single_product_summary', 'moc_child_single_roast_label', 4 );
	add_action( 'woocommerce_single_product_summary', 'moc_child_single_flavor_chips', 12 );
	add_action( 'woocommerce_single_product_summary', 'moc_child_single_perks', 35 );
	remove_action( 'woocommerce_after_single_product_summary', 'storefront_single_product_pagination', 30 );
	remove_action( 'storefront_after_footer', 'storefront_sticky_single_add_to_cart', 999 );
}
add_action( 'wp', 'moc_child_product_hooks', 20 );

/**
 * Roast label above the product title.
 *
 * @return void
 */
function moc_child_single_roast_label() {
	global $product;
	moc_child_loop_roast_label( $product );
}

/**
 * Flavor notes as chips under the price.
 *
 * @return void
 */
function moc_child_single_flavor_chips() {
	global $product;
	$terms = moc_child_product_terms( $product, 'pa_flavor-notes' );
	if ( ! $terms ) {
		return;
	}
	echo '<ul class="notes moc-flavor-chips" aria-label="' . esc_attr__( 'Flavor notes', 'moc' ) . '">';
	foreach ( $terms as $term ) {
		echo '<li class="chip">' . esc_html( $term->name ) . '</li>';
	}
	echo '</ul>';
}

/**
 * Trust lines under the description (roasting, free shipping threshold, origin).
 *
 * @return void
 */
function moc_child_single_perks() {
	global $product;
	$threshold = moc_child_free_shipping_threshold();
	$perks     = array();
	if ( $threshold > 0 ) {
		/* translators: %s: free shipping threshold, e.g. $50. */
		$perks[] = array( 'truck', sprintf( __( 'Free shipping on orders over %s', 'moc' ), moc_child_format_amount( $threshold ) ) );
	}
	$origins = moc_child_product_terms( $product, 'pa_origin' );
	if ( $origins ) {
		/* translators: %s: handling time from Settings › Mộc Roastery, e.g. "48 hours". */
		array_unshift( $perks, array( 'flame', sprintf( __( 'Roasted to order, ships within %s', 'moc' ), moc_child_handling_time() ) ) );
		/* translators: %s: growing regions, e.g. Da Lat. */
		$perks[] = array( 'leaf', sprintf( __( 'Grown by smallholders around %s', 'moc' ), implode( ' & ', wp_list_pluck( $origins, 'name' ) ) ) );
	}
	echo '<ul class="perks">';
	foreach ( $perks as $perk ) {
		echo '<li>';
		moc_child_the_icon( $perk[0], 'icon--sm' );
		echo esc_html( $perk[1] ) . '</li>';
	}
	echo '</ul>';
}

/**
 * Product options are select boxes styled with selectWoo (CR-01.8 replaces the Weight pills of DR-08):
 * one quantity box, every other choice a select. WooCommerce's <select> stays the source of truth;
 * assets/js/selects.js turns it into a selectWoo box (native select without JavaScript).
 *
 * @param array $args wc_dropdown_variation_attribute_options() arguments.
 * @return array
 */
function moc_child_variation_select_args( $args ) {
	if ( is_array( $args ) ) {
		$args['class'] = trim( ( isset( $args['class'] ) ? (string) $args['class'] : '' ) . ' moc-select' );
	}
	return $args;
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_args', 'moc_child_variation_select_args' );

/**
 * Inline hint under the options (LAY-023): shown instead of WooCommerce's alert() when "Add to cart" is
 * pressed before every option is chosen (assets/js/shop-ui.js fills it).
 *
 * @return void
 */
function moc_child_variation_hint() {
	global $product;
	if ( ! $product instanceof WC_Product_Variable ) {
		return;
	}
	$labels = array();
	foreach ( array_keys( $product->get_variation_attributes() ) as $attribute ) {
		$labels[] = wc_attribute_label( $attribute, $product );
	}
	$last = array_pop( $labels );
	/* translators: 1: e.g. "Weight", 2: e.g. "Grind". */
	$names = $labels ? sprintf( __( '%1$s and %2$s', 'moc' ), implode( ', ', $labels ), $last ) : $last;
	/* translators: %s: option names, e.g. "Weight and Grind". */
	$text = sprintf( __( 'Choose %s first.', 'moc' ), $names );
	printf(
		'<p class="moc-pick-msg" id="moc-pick-msg" role="status" aria-live="polite" data-msg="%s"></p>',
		esc_attr( $text )
	);
}
add_action( 'woocommerce_after_variations_table', 'moc_child_variation_hint' );

/**
 * Related products: four, in a four-column row, "You may also like".
 *
 * @param array $args Related products arguments.
 * @return array
 */
function moc_child_related_args( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'moc_child_related_args', 20 );

/**
 * Products that do not track stock still show "In stock" on the product page (design badge).
 *
 * @param string     $text    Availability text.
 * @param WC_Product $product Product or variation.
 * @return string
 */
function moc_child_availability_text( $text, $product = null ) {
	if ( '' === $text && $product instanceof WC_Product && $product->is_in_stock() ) {
		return __( 'In stock', 'moc' );
	}
	return $text;
}
add_filter( 'woocommerce_get_availability_text', 'moc_child_availability_text', 10, 2 );

/**
 * Related products heading.
 *
 * @return string
 */
function moc_child_related_heading() {
	return __( 'You may also like', 'moc' );
}
add_filter( 'woocommerce_product_related_products_heading', 'moc_child_related_heading' );

/**
 * Product page script: the summary price follows the chosen variation; selectWoo option boxes.
 *
 * @return void
 */
function moc_child_product_scripts() {
	if ( ! is_product() ) {
		return;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product || ! $product->is_type( 'variable' ) ) {
		return;
	}
	wp_enqueue_script(
		'moc-product',
		get_stylesheet_directory_uri() . '/assets/js/product.js',
		array( 'jquery', 'wc-add-to-cart-variation' ),
		MOC_CHILD_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	moc_child_enqueue_selects();
}
add_action( 'wp_enqueue_scripts', 'moc_child_product_scripts', 20 );
