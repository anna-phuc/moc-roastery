<?php
/**
 * The template for displaying product content within loops
 *
 * Mộc Roastery override (moc-child). Copied from WooCommerce 11.3.1
 * `templates/content-product.php` (template @version 9.4.0). Changes, kept minimal:
 * 1. "Sold out" badge for out-of-stock products (after the image).
 * 2. Roast label (term of `pa_roast`) above the title.
 * 3. Up to 3 flavor notes (terms of `pa_flavor-notes`) below the title.
 * Items 2–3 print nothing when the product has no such term (gear, gift combo).
 * All WooCommerce hooks are kept in their original order.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Moc_Child
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Check if the product is a valid WooCommerce product and ensure its visibility before proceeding.
if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}
?>
<li <?php wc_product_class( moc_child_card_reveal_class(), $product ); ?>>
	<?php
	/**
	 * Hook: woocommerce_before_shop_loop_item.
	 *
	 * @hooked woocommerce_template_loop_product_link_open - 10
	 */
	do_action( 'woocommerce_before_shop_loop_item' );

	/**
	 * Hook: woocommerce_before_shop_loop_item_title.
	 *
	 * @hooked woocommerce_show_product_loop_sale_flash - 10
	 * @hooked woocommerce_template_loop_product_thumbnail - 10
	 */
	do_action( 'woocommerce_before_shop_loop_item_title' );

	// Mộc: "Sold out" badge, then the roast label above the title.
	moc_child_loop_stock_badge( $product );
	moc_child_loop_roast_label( $product );

	/**
	 * Hook: woocommerce_shop_loop_item_title.
	 *
	 * @hooked woocommerce_template_loop_product_title - 10
	 */
	do_action( 'woocommerce_shop_loop_item_title' );

	// Mộc: up to three flavor notes below the title.
	moc_child_loop_flavor_notes( $product );

	/**
	 * Hook: woocommerce_after_shop_loop_item_title.
	 *
	 * @hooked woocommerce_template_loop_rating - 5
	 * @hooked woocommerce_template_loop_price - 10
	 */
	do_action( 'woocommerce_after_shop_loop_item_title' );

	/**
	 * Hook: woocommerce_after_shop_loop_item.
	 *
	 * @hooked woocommerce_template_loop_product_link_close - 5
	 * @hooked woocommerce_template_loop_add_to_cart - 10
	 */
	do_action( 'woocommerce_after_shop_loop_item' );
	?>
</li>
