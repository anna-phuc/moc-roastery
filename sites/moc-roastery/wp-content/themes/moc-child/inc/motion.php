<?php
/**
 * Motion and small mobile helpers (T21, cross-site 3; design DR-03/DR-06).
 *
 * - assets/js/motion.js (< 3 KB, defer, no library): scroll reveal, back to top, parallax, sticky bar visibility.
 * - assets/js/shop-ui.js (cart and product pages): qty stepper, sticky "Add to cart" button and price.
 * - Back to top button, sticky "Total + Checkout" bar (cart) and "Add to cart" bar (product page) below 1024 px.
 * - −/+ buttons around WooCommerce quantity inputs (shown only when JavaScript runs).
 * - Our Story: full-width parallax banner with the page title (the banner image is the LCP: no lazy, no reveal).
 * Everything stops moving with prefers-reduced-motion (CSS section 15 and motion.js).
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue motion.js on every front-end page.
 *
 * @return void
 */
function moc_child_motion_script() {
	wp_enqueue_script(
		'moc-child-motion',
		get_stylesheet_directory_uri() . '/assets/js/motion.js',
		array(),
		MOC_CHILD_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( function_exists( 'is_cart' ) && ( is_cart() || is_product() ) ) {
		wp_enqueue_script(
			'moc-child-shop-ui',
			get_stylesheet_directory_uri() . '/assets/js/shop-ui.js',
			array(),
			MOC_CHILD_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'moc_child_motion_script', 45 );

/**
 * Back to top button (hidden until the visitor has scrolled 600 px; motion.js).
 *
 * @return void
 */
function moc_child_back_to_top() {
	printf(
		'<button class="to-top" type="button" aria-label="%1$s">%2$s</button>',
		esc_attr__( 'Back to top', 'moc' ),
		wp_kses( moc_child_icon( 'arrow-up' ), moc_child_icon_kses() )
	);
}
add_action( 'wp_footer', 'moc_child_back_to_top', 5 );

/**
 * Decrease button before WooCommerce quantity inputs.
 *
 * @return void
 */
function moc_child_qty_minus() {
	printf(
		'<button type="button" class="qty-btn" data-step="-1" aria-label="%1$s">%2$s</button>',
		esc_attr__( 'Decrease quantity', 'moc' ),
		wp_kses( moc_child_icon( 'minus', 'icon--sm' ), moc_child_icon_kses() )
	);
}
add_action( 'woocommerce_before_quantity_input_field', 'moc_child_qty_minus' );

/**
 * Increase button after WooCommerce quantity inputs.
 *
 * @return void
 */
function moc_child_qty_plus() {
	printf(
		'<button type="button" class="qty-btn" data-step="1" aria-label="%1$s">%2$s</button>',
		esc_attr__( 'Increase quantity', 'moc' ),
		wp_kses( moc_child_icon( 'plus', 'icon--sm' ), moc_child_icon_kses() )
	);
}
add_action( 'woocommerce_after_quantity_input_field', 'moc_child_qty_plus' );

/**
 * Cart: sticky "Total + Checkout" bar (< 1024 px), printed inside the cart totals so WooCommerce's AJAX
 * cart update refreshes the amount with them. Hidden while the real "Proceed to checkout" button is on screen.
 *
 * @return void
 */
function moc_child_cart_sticky_bar() {
	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}
	?>
	<div class="sticky-bar" data-watch=".wc-proceed-to-checkout .checkout-button" role="region" aria-label="<?php esc_attr_e( 'Cart total', 'moc' ); ?>">
		<div class="sticky-bar__info"><span class="muted"><?php esc_html_e( 'Total', 'moc' ); ?></span><strong><?php echo wp_kses_post( WC()->cart->get_total() ); ?></strong></div>
		<a class="btn btn--primary" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Checkout', 'moc' ); ?></a>
	</div>
	<?php
}
add_action( 'woocommerce_after_cart_totals', 'moc_child_cart_sticky_bar' );

/**
 * Product page: sticky "Add to cart" bar (< 1024 px) for products that can be bought from the page
 * (simple and variable, in stock). The button clicks the real one, or points to the first empty option.
 *
 * @return void
 */
function moc_child_product_sticky_bar() {
	global $product;
	if ( ! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() || ! $product->is_type( array( 'simple', 'variable' ) ) ) {
		return;
	}
	?>
	<div class="sticky-bar" data-watch="form.cart .single_add_to_cart_button" role="region" aria-label="<?php esc_attr_e( 'Add to cart', 'moc' ); ?>">
		<div class="sticky-bar__info"><span class="sticky-bar__name"><?php echo esc_html( $product->get_name() ); ?></span><strong data-moc-price><?php echo wp_kses_post( $product->get_price_html() ); ?></strong></div>
		<?php if ( $product->is_type( 'variable' ) ) : ?>
			<?php // LAY-023: "Choose options" (outline) until every option is chosen, then "Add to cart" (product.js sets body.moc-options-ready). ?>
			<button class="btn btn--primary sticky-bar__atc sticky-bar__atc--pick" type="button" data-moc-atc><span class="when-pick"><?php esc_html_e( 'Choose options', 'moc' ); ?></span><span class="when-ready"><?php esc_html_e( 'Add to cart', 'moc' ); ?></span></button>
		<?php else : ?>
			<button class="btn btn--primary sticky-bar__atc" type="button" data-moc-atc><?php esc_html_e( 'Add to cart', 'moc' ); ?></button>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'woocommerce_after_single_product', 'moc_child_product_sticky_bar' );

/**
 * Our Story: full-width parallax banner (featured image, dark overlay) carrying the page H1 and the lead.
 * Replaces Storefront's page title for that page only.
 *
 * @return void
 */
function moc_child_story_banner() {
	if ( ! is_page( 'our-story' ) || ! has_post_thumbnail() ) {
		return;
	}
	remove_action( 'storefront_page', 'storefront_page_header', 10 );
	$lead = (string) get_post_meta( get_the_ID(), 'moc_meta_description', true );
	?>
	<section class="moc-parallax page-banner" aria-labelledby="moc-story-h">
		<?php
		the_post_thumbnail(
			'full',
			array(
				'class'         => 'moc-parallax__bg',
				'alt'           => '',
				'loading'       => false,
				'fetchpriority' => 'high',
				'sizes'         => '100vw',
			)
		);
		?>
		<div class="page-banner__inner">
			<span class="eyebrow"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
			<h1 id="moc-story-h" class="entry-title"><?php the_title(); ?></h1>
			<?php if ( '' !== $lead ) : ?>
				<p><?php echo esc_html( $lead ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
add_action( 'storefront_page', 'moc_child_story_banner', 5 );

/**
 * Reveal class for product cards outside the shop grid (home best sellers, related products, 404, empty cart).
 * The shop, category and search grids are replaced by the AJAX filter, so they stay static.
 * Used by woocommerce/content-product.php.
 *
 * @return string
 */
function moc_child_card_reveal_class() {
	if ( is_shop() || is_product_taxonomy() || is_search() ) {
		return '';
	}
	return 'moc-reveal';
}
