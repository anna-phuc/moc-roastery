<?php
/**
 * Cart, checkout, thank-you and My account (classic shortcodes) – T16.
 *
 * - Lean checkout: no Company / Address line 2 (billing and shipping), email first, optional phone,
 *   order notes renamed "Delivery notes", ZIP with a numeric keyboard (design DR-09b).
 * - Mobile order summary at the top of the checkout form (DR-03), refreshed with the order review fragments.
 * - Thank-you page: brew guide suggestions + "Continue shopping".
 * - Empty cart: friendlier copy, "Shop coffee" and the best sellers (DR-10.3).
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Address fields shared by billing and shipping: drop Company and Address line 2.
 *
 * @param array $fields Default address fields.
 * @return array
 */
function moc_child_address_fields( $fields ) {
	unset( $fields['company'], $fields['address_2'] );

	if ( isset( $fields['address_1'] ) ) {
		$fields['address_1']['placeholder'] = __( 'House number and street name', 'moc' );
	}
	if ( isset( $fields['postcode'] ) ) {
		$fields['postcode']['custom_attributes'] = array_merge(
			isset( $fields['postcode']['custom_attributes'] ) ? (array) $fields['postcode']['custom_attributes'] : array(),
			array( 'inputmode' => 'numeric' )
		);
	}
	return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'moc_child_address_fields', 20 );

/**
 * Checkout fields: belt and braces for the removed fields, email first, optional phone, delivery notes.
 *
 * @param array $fields Checkout fields by group.
 * @return array
 */
function moc_child_checkout_fields( $fields ) {
	foreach ( array( 'billing', 'shipping' ) as $group ) {
		unset( $fields[ $group ][ $group . '_company' ], $fields[ $group ][ $group . '_address_2' ] );
	}

	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['priority']    = 5;
		$fields['billing']['billing_email']['description'] = __( 'For your order confirmation', 'moc' );
		$fields['billing']['billing_email']['class']       = array( 'form-row-wide' );
	}
	if ( isset( $fields['billing']['billing_phone'] ) ) {
		$fields['billing']['billing_phone']['required']    = false;
		$fields['billing']['billing_phone']['label']       = __( 'Phone', 'moc' );
		$fields['billing']['billing_phone']['description'] = __( 'For delivery questions', 'moc' );
	}
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['label']       = __( 'Delivery notes', 'moc' );
		$fields['order']['order_comments']['placeholder'] = __( 'Notes about your delivery, e.g. leave the parcel with the front desk.', 'moc' );
	}
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'moc_child_checkout_fields', 20 );

/**
 * "Additional information" heading (shown when no shipping is needed) → "Delivery notes".
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $domain      Text domain.
 * @return string
 */
function moc_child_checkout_strings( $translation, $text, $domain ) {
	if ( 'woocommerce' !== $domain ) {
		return $translation;
	}
	switch ( $text ) {
		case 'Additional information':
			return did_action( 'wp' ) && function_exists( 'is_checkout' ) && is_checkout() ? __( 'Delivery notes', 'moc' ) : $translation;
		case 'Billing details':
			return __( 'Contact and delivery', 'moc' );
		case 'Coupon code':
			return __( 'Enter code', 'moc' );
		case 'Coupon:':
			// LAY-030: label of the coupon field, now visible (cart and checkout).
			return __( 'Coupon code', 'moc' );
		case 'Login':
			// LAY-028: the button of the checkout / order-pay / order-received login form says "Log in" like My account.
			return moc_child_in_login_form() ? __( 'Log in', 'moc' ) : $translation;
	}
	return $translation;
}

/**
 * Whether WooCommerce is printing the fields part of a login form (between `woocommerce_login_form` and
 * `woocommerce_login_form_end`) – there the only "Login" string is the submit button, not the My account heading.
 *
 * @param bool|null $set New state.
 * @return bool
 */
function moc_child_in_login_form( $set = null ) {
	static $inside = false;
	if ( null !== $set ) {
		$inside = (bool) $set;
	}
	return $inside;
}
add_action( 'woocommerce_login_form', static fn() => moc_child_in_login_form( true ), 999 );
add_action( 'woocommerce_login_form_end', static fn() => moc_child_in_login_form( false ), 1 );

/**
 * Attach the string filter on the front end only (keeps admin screens untouched).
 *
 * @return void
 */
function moc_child_checkout_strings_init() {
	if ( ! is_admin() || wp_doing_ajax() ) {
		add_filter( 'gettext', 'moc_child_checkout_strings', 10, 3 );
	}
}
add_action( 'init', 'moc_child_checkout_strings_init' );

/**
 * Order summary lines for the mobile summary (escaped HTML).
 *
 * @return string
 */
function moc_child_order_peek_lines() {
	$cart = WC()->cart;
	if ( ! $cart ) {
		return '<div class="order-peek__lines"></div>';
	}

	$html = '<div class="order-peek__lines">';
	foreach ( $cart->get_cart() as $item ) {
		$product = isset( $item['data'] ) ? $item['data'] : null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}
		$qty   = (int) $item['quantity'];
		$html .= sprintf(
			'<div class="review-line"><span>%1$s <strong>&times;&nbsp;%2$s</strong></span><span>%3$s</span></div>',
			esc_html( wp_strip_all_tags( $product->get_name() ) ),
			esc_html( (string) $qty ),
			wp_kses_post( $cart->get_product_subtotal( $product, $qty ) )
		);
	}
	if ( $cart->get_discount_total() > 0 ) {
		$html .= sprintf(
			'<div class="review-line"><span>%1$s</span><span>&minus;%2$s</span></div>',
			esc_html__( 'Discount', 'moc' ),
			wp_kses_post( wc_price( $cart->get_discount_total() ) )
		);
	}
	if ( $cart->needs_shipping() && $cart->show_shipping() ) {
		$html .= sprintf(
			'<div class="review-line"><span>%1$s</span><span>%2$s</span></div>',
			esc_html__( 'Shipping', 'moc' ),
			wp_kses_post( wc_price( (float) $cart->get_shipping_total() ) )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Order total for the mobile summary.
 *
 * @return string
 */
function moc_child_order_peek_total() {
	$total = WC()->cart ? WC()->cart->get_total() : '';
	return '<strong class="order-peek__total">' . wp_kses_post( $total ) . '</strong>';
}

/**
 * "Back to cart" link and the mobile order summary above the checkout form (< 1024 px; DR-03, DR-09a).
 *
 * @return void
 */
function moc_child_checkout_top() {
	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}
	printf(
		'<p class="moc-back-cart"><a class="link-arrow" href="%1$s">%2$s%3$s</a></p>',
		esc_url( wc_get_cart_url() ),
		wp_kses( moc_child_icon( 'arrow-right', 'icon--sm icon--flip' ), moc_child_icon_kses() ),
		esc_html__( 'Back to cart', 'moc' )
	);
	echo '<details class="order-peek"><summary><span>' . esc_html__( 'Show order summary', 'moc' ) . '</span>';
	echo moc_child_order_peek_total(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in moc_child_order_peek_total().
	echo '</summary>';
	echo moc_child_order_peek_lines(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in moc_child_order_peek_lines().
	echo '</details>';
}
add_action( 'woocommerce_before_checkout_form', 'moc_child_checkout_top', 5 );

/**
 * Keep the mobile summary in step with the order review (shipping, coupons).
 *
 * @param array $fragments Selector => HTML.
 * @return array
 */
function moc_child_order_peek_fragments( $fragments ) {
	$fragments['.order-peek__total'] = moc_child_order_peek_total();
	$fragments['.order-peek__lines'] = moc_child_order_peek_lines();
	return $fragments;
}
add_filter( 'woocommerce_update_order_review_fragments', 'moc_child_order_peek_fragments' );

/**
 * Group the "Your order" heading and the order review in one card (second column ≥ 1024 px, sticky).
 * WooCommerce prints the heading and #order_review as siblings between these two hooks.
 *
 * @return void
 */
function moc_child_review_open() {
	echo '<div class="moc-review">';
}
add_action( 'woocommerce_checkout_before_order_review_heading', 'moc_child_review_open', 1 );

/**
 * Close the order review card.
 *
 * @return void
 */
function moc_child_review_close() {
	echo '</div>';
}
add_action( 'woocommerce_checkout_after_order_review', 'moc_child_review_close', 99 );

/**
 * Trust line under "Place order".
 *
 * @return void
 */
function moc_child_checkout_trust() {
	echo '<p class="moc-trust">' . wp_kses( moc_child_icon( 'lock', 'icon--sm' ), moc_child_icon_kses() ) . esc_html__( 'Secure checkout · test mode demo, no real payment', 'moc' ) . '</p>';
}
add_action( 'woocommerce_review_order_after_submit', 'moc_child_checkout_trust' );

/**
 * Same trust line under "Proceed to checkout" in the cart totals.
 *
 * @return void
 */
function moc_child_cart_trust() {
	echo '<p class="moc-trust">' . wp_kses( moc_child_icon( 'lock', 'icon--sm' ), moc_child_icon_kses() ) . esc_html__( 'Secure checkout · test mode demo', 'moc' ) . '</p>';
}
add_action( 'woocommerce_proceed_to_checkout', 'moc_child_cart_trust', 30 );

/**
 * Thank-you text.
 *
 * @return string
 */
function moc_child_thankyou_text() {
	// Settings › Mộc Roastery › Order thank-you message (BE-MOC-07).
	/* translators: %s: handling time from Settings › Mộc Roastery, e.g. "48 hours". */
	return moc_child_setting_text( 'thankyou_text', sprintf( __( 'Thank you – your order has been received. We roast to order and pack within %s.', 'moc' ), moc_child_handling_time() ) );
}
add_filter( 'woocommerce_thankyou_order_received_text', 'moc_child_thankyou_text' );

/**
 * Thank-you page: brew guide suggestions and "Continue shopping".
 *
 * @return void
 */
function moc_child_thankyou_brew() {
	$parent = get_page_by_path( 'brew-guides' );
	if ( ! $parent instanceof WP_Post ) {
		return;
	}
	$guides = get_pages(
		array(
			'parent'      => $parent->ID,
			'sort_column' => 'menu_order',
			'post_status' => 'publish',
		)
	);
	?>
	<section class="moc-thanks-brew" aria-labelledby="moc-thanks-brew-h">
		<h2 id="moc-thanks-brew-h"><?php esc_html_e( 'While your coffee is on its way', 'moc' ); ?></h2>
		<p class="muted"><?php esc_html_e( 'Pick a brew guide for the first cup – ratios, water temperature and step-by-step timing.', 'moc' ); ?></p>
		<?php if ( $guides ) : ?>
			<ul class="moc-guide-links">
				<?php foreach ( $guides as $guide ) : ?>
					<li>
						<a href="<?php echo esc_url( get_permalink( $guide ) ); ?>">
							<?php
							if ( has_post_thumbnail( $guide ) ) {
								echo get_the_post_thumbnail(
									$guide,
									'medium',
									array(
										'alt'     => '',
										'loading' => 'lazy',
									)
								);
							}
							?>
							<span><?php echo esc_html( get_the_title( $guide ) ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<p><a class="btn btn--primary" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'moc' ); ?></a></p>
	</section>
	<?php
}
add_action( 'woocommerce_thankyou', 'moc_child_thankyou_brew', 20 );

/**
 * Empty cart: a friendlier line under WooCommerce's message, and the best sellers (shown after the button via CSS order).
 *
 * @return void
 */
function moc_child_cart_empty_more() {
	// Settings › Mộc Roastery › Empty cart message (BE-MOC-07).
	$lead = moc_child_setting_text( 'empty_cart_text', __( 'Fresh beans are roasted every week in Da Lat. Start with one of our favourites.', 'moc' ) );
	if ( '' !== $lead ) {
		echo '<p class="moc-empty-cart__lead">' . esc_html( $lead ) . '</p>';
	}
	if ( shortcode_exists( 'moc_best_sellers' ) ) {
		echo '<section class="moc-empty-cart__more" aria-labelledby="moc-empty-best-h"><h2 id="moc-empty-best-h">' . esc_html__( 'Best sellers', 'moc' ) . '</h2>';
		echo do_shortcode( '[moc_best_sellers limit="4"]' );
		echo '</section>';
	}
}
add_action( 'woocommerce_cart_is_empty', 'moc_child_cart_empty_more', 20 );

/**
 * Shorter required-field messages (LAY-014): "First name is a required field." instead of "Billing First
 * name …" while there is only one address on the form (the "Contact and delivery" group). Shipping fields
 * keep their "Shipping" prefix, so the two addresses stay distinguishable.
 *
 * @param string $notice      Notice HTML from WooCommerce.
 * @param string $field_label Label with the group prefix.
 * @param string $key         Field key, e.g. billing_first_name.
 * @return string
 */
function moc_child_required_field_notice( $notice, $field_label = '', $key = '' ) {
	if ( ! is_string( $key ) || 0 !== strpos( $key, 'billing_' ) || ! function_exists( 'WC' ) || ! WC()->checkout() ) {
		return $notice;
	}
	$fields = WC()->checkout()->get_checkout_fields( 'billing' );
	if ( empty( $fields[ $key ]['label'] ) ) {
		return $notice;
	}
	/* translators: %s: field name, e.g. First name. */
	return sprintf( __( '%s is a required field.', 'moc' ), '<strong>' . esc_html( wp_strip_all_tags( (string) $fields[ $key ]['label'] ) ) . '</strong>' );
}
add_filter( 'woocommerce_checkout_required_field_notice', 'moc_child_required_field_notice', 10, 3 );

/**
 * "Have a coupon? Click here to enter your code": WooCommerce gives the link aria-label "Enter your coupon
 * code", which does not contain the visible words (axe label-content-name-mismatch, serious). Same markup
 * without the aria-label – the visible text is the name.
 *
 * @return string
 */
function moc_child_checkout_coupon_message() {
	return esc_html__( 'Have a coupon?', 'woocommerce' ) . ' <a href="#" role="button" aria-controls="woocommerce-checkout-form-coupon" aria-expanded="false" class="showcoupon">' . esc_html__( 'Click here to enter your code', 'woocommerce' ) . '</a>'; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own strings, kept for its translations.
}
add_filter( 'woocommerce_checkout_coupon_message', 'moc_child_checkout_coupon_message' );

/**
 * Checkout script (LAY-014): after a failed "Place order", the list at the top becomes one summary line
 * ("Please check the 7 highlighted fields") linking to the first field, because WooCommerce already prints
 * each message under its field; errors that belong to no field (payment, shipping) stay in the list.
 * Also names the Country/State boxes of WooCommerce's selectWoo (axe aria-input-field-name) – on the
 * checkout and on My account → Addresses → Edit.
 *
 * @return void
 */
function moc_child_checkout_script() {
	if ( ! function_exists( 'is_checkout' ) ) {
		return;
	}
	$checkout = is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && ! is_wc_endpoint_url( 'order-pay' );
	if ( ! $checkout && ! is_wc_endpoint_url( 'edit-address' ) ) {
		return;
	}
	wp_enqueue_script(
		'moc-checkout',
		get_stylesheet_directory_uri() . '/assets/js/checkout.js',
		array( 'jquery' ),
		MOC_CHILD_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	wp_localize_script(
		'moc-checkout',
		'mocCheckout',
		array(
			/* translators: %d: number of fields with an error. */
			'many' => __( 'Please check the %d highlighted fields below.', 'moc' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'moc_child_checkout_script', 20 );

/**
 * My account menu without "Downloads" (E2E-003): the shop sells no downloadable products.
 *
 * @param array $items Endpoint => label.
 * @return array
 */
function moc_child_account_menu_items( $items ) {
	unset( $items['downloads'] );
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'moc_child_account_menu_items', 20 );

/**
 * "Return to shop" → "Shop coffee".
 *
 * @return string
 */
function moc_child_return_to_shop_text() {
	return __( 'Shop coffee', 'moc' );
}
add_filter( 'woocommerce_return_to_shop_text', 'moc_child_return_to_shop_text' );
