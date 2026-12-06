<?php
/**
 * Free shipping progress bar (T15): "You're $X away from free shipping."
 *
 * - Shown at the top of the cart (woocommerce_before_cart) and in the mini-cart
 *   (woocommerce_widget_shopping_cart_before_buttons); nothing when the cart is empty.
 * - Amount compared: WC()->cart->get_subtotal() – item subtotal BEFORE coupons, excluding tax
 *   (taxes are off). This matches the Free shipping method settings (min $50,
 *   `ignore_discounts` = yes, set by seed/setup-woo.php), so the bar and checkout agree.
 * - Threshold (BE-MOC-03): ONE source, the "Minimum order amount" (`min_amount`) of WooCommerce's Free shipping
 *   method (WooCommerce › Settings › Shipping › zone › Free shipping). The cart bar uses the zone that matches
 *   the customer's address; shop-wide messages (announcement bar, hero, product perks, [moc_free_shipping_threshold])
 *   use the lowest minimum of all enabled Free shipping methods. The old option `moc_free_shipping_threshold`
 *   is only read when WooCommerce's shipping classes are not loaded (it is kept, not deleted).
 * - Kept up to date without a page reload: the mini-cart is a WooCommerce fragment
 *   (div.widget_shopping_cart_content) and the cart bar is added as its own fragment,
 *   refreshed after add to cart and after the cart page's AJAX update (updated_wc_div).
 * - When free shipping is available at checkout, the paid flat rate is hidden so the
 *   customer sees $0.00 shipping.
 * - Shortcodes: [moc_free_shipping_threshold] ("$50"; zone="United States" for one zone) and
 *   [moc_free_shipping_bar] (the progress bar, anywhere in page content).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Minimum order amount of every enabled Free shipping method that has one, by zone ID
 * (0 = "Locations not covered by your other zones"). Cached for the request.
 *
 * @return array<int, array{name: string, amount: float}>
 */
function moc_core_free_shipping_zone_minimums() {
	static $minimums = null;
	if ( null !== $minimums ) {
		return $minimums;
	}
	$minimums = array();
	if ( ! class_exists( 'WC_Shipping_Zones' ) || ! function_exists( 'WC' ) ) {
		return $minimums;
	}
	$zones = array();
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		$zones[ (int) $zone['zone_id'] ] = array( (string) $zone['zone_name'], (array) $zone['shipping_methods'] );
	}
	$rest     = WC_Shipping_Zones::get_zone( 0 );
	$zones[0] = array( $rest ? $rest->get_zone_name() : '', $rest ? $rest->get_shipping_methods( true ) : array() );

	foreach ( $zones as $zone_id => $zone ) {
		foreach ( $zone[1] as $method ) {
			if ( ! $method instanceof WC_Shipping_Method || 'free_shipping' !== $method->id || 'yes' !== $method->enabled ) {
				continue;
			}
			$requires = (string) $method->get_option( 'requires' );
			$amount   = $method->get_option( 'min_amount', 0 );
			$amount   = is_numeric( wc_format_decimal( $amount ) ) ? (float) wc_format_decimal( $amount ) : 0.0;
			if ( $amount > 0 && in_array( $requires, array( 'min_amount', 'either', 'both' ), true ) ) {
				$current              = isset( $minimums[ $zone_id ] ) ? $minimums[ $zone_id ]['amount'] : INF;
				$minimums[ $zone_id ] = array(
					'name'   => $zone[0],
					'amount' => min( $current, $amount ),
				);
			}
		}
	}
	return $minimums;
}

/**
 * Free shipping threshold in store currency.
 *
 * @param int|string|null $zone Zone ID or zone name; null = lowest minimum of all zones.
 * @return float 0 when no enabled Free shipping method has a minimum order amount (no free shipping offer).
 */
function moc_core_free_shipping_threshold( $zone = null ) {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		// Legacy fallback (WooCommerce inactive): the option the seed used to write.
		$value = get_option( 'moc_free_shipping_threshold', 0 );
		$value = is_numeric( $value ) ? (float) $value : 0.0;
	} else {
		$minimums = moc_core_free_shipping_zone_minimums();
		$value    = 0.0;
		if ( null === $zone || '' === $zone ) {
			$value = $minimums ? (float) min( wp_list_pluck( $minimums, 'amount' ) ) : 0.0;
		} else {
			foreach ( $minimums as $zone_id => $data ) {
				if ( ( is_numeric( $zone ) && (int) $zone === $zone_id ) || 0 === strcasecmp( trim( (string) $zone ), $data['name'] ) ) {
					$value = $data['amount'];
					break;
				}
			}
		}
	}

	/**
	 * Filter the free shipping threshold.
	 *
	 * @param float           $value Threshold (0 = no free shipping by order amount).
	 * @param int|string|null $zone  Zone asked for.
	 */
	$value = (float) apply_filters( 'moc_core_free_shipping_threshold', $value, $zone );
	return $value > 0 ? $value : 0.0;
}

/**
 * Threshold for the current cart: the zone matching the customer's shipping address (guests: the default
 * location, US – store.php); the shop-wide value when the destination is unknown.
 *
 * @return float
 */
function moc_core_cart_free_shipping_threshold() {
	if ( function_exists( 'WC' ) && WC()->cart && class_exists( 'WC_Shipping_Zones' ) ) {
		$packages = WC()->cart->get_shipping_packages();
		$package  = $packages ? reset( $packages ) : array();
		// Unknown destination (no country yet): the shop-wide value rather than the "not covered" zone.
		if ( ! empty( $package['destination']['country'] ) ) {
			$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
			if ( $zone instanceof WC_Shipping_Zone && null !== $zone->get_id() ) {
				return moc_core_free_shipping_threshold( (int) $zone->get_id() );
			}
		}
	}
	return moc_core_free_shipping_threshold();
}

/**
 * Amount as short text: "$50" (no decimals for whole amounts), "$49.50" otherwise.
 *
 * @param float $amount Amount.
 * @return string Plain text.
 */
function moc_core_format_amount( $amount ) {
	$amount   = (float) $amount;
	$decimals = floor( $amount ) === $amount ? 0 : wc_get_price_decimals();
	return wp_strip_all_tags( html_entity_decode( wc_price( $amount, array( 'decimals' => $decimals ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * [moc_free_shipping_threshold] – "$50"; [moc_free_shipping_threshold zone="Rest of world"] for one zone.
 * Prints nothing when there is no free shipping by order amount.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function moc_core_shortcode_free_shipping_threshold( $atts ) {
	$atts  = shortcode_atts( array( 'zone' => '' ), $atts, 'moc_free_shipping_threshold' );
	$value = moc_core_free_shipping_threshold( '' !== $atts['zone'] ? sanitize_text_field( (string) $atts['zone'] ) : null );
	return $value > 0 && function_exists( 'wc_price' ) ? esc_html( moc_core_format_amount( $value ) ) : '';
}
add_shortcode( 'moc_free_shipping_threshold', 'moc_core_shortcode_free_shipping_threshold' );

/**
 * [moc_free_shipping_bar] – the cart progress bar in page content (empty while the cart is empty; refreshed
 * with the cart fragments like the bar on the cart page).
 *
 * @return string
 */
function moc_core_shortcode_free_shipping_bar() {
	return '<div class="moc-fsbar-slot moc-fsbar-slot--page">' . moc_core_free_shipping_bar( 'page' ) . '</div>';
}
add_shortcode( 'moc_free_shipping_bar', 'moc_core_shortcode_free_shipping_bar' );

/**
 * Empty the page cache when a Free shipping method changes (the threshold is printed on cached pages).
 *
 * @param string $option Option name.
 * @return void
 */
function moc_core_free_shipping_changed( $option ) {
	if ( is_string( $option ) && preg_match( '/^woocommerce_free_shipping_\d+_settings$/', $option ) && function_exists( 'moc_core_flush_page_cache' ) ) {
		moc_core_flush_page_cache();
	}
}
add_action( 'updated_option', 'moc_core_free_shipping_changed' );
add_action( 'added_option', 'moc_core_free_shipping_changed' );
add_action( 'woocommerce_shipping_zone_method_status_toggled', 'moc_core_flush_page_cache' );
add_action( 'woocommerce_shipping_zone_method_added', 'moc_core_flush_page_cache' );
add_action( 'woocommerce_shipping_zone_method_deleted', 'moc_core_flush_page_cache' );

/**
 * Progress bar markup ('' when the cart is empty or there is no free shipping by order amount).
 *
 * @param string $context "cart", "mini" or "page" (used for unique IDs and a modifier class).
 * @return string
 */
function moc_core_free_shipping_bar( $context = 'cart' ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return '';
	}
	$context   = in_array( $context, array( 'mini', 'page' ), true ) ? $context : 'cart';
	$threshold = moc_core_cart_free_shipping_threshold();
	if ( $threshold <= 0 ) {
		return '';
	}
	$subtotal  = (float) WC()->cart->get_subtotal();
	$remaining = max( 0, $threshold - $subtotal );
	$percent   = (int) min( 100, floor( $subtotal / $threshold * 100 ) );
	$msg_id    = 'moc-fsbar-msg-' . $context;

	if ( $remaining > 0 ) {
		$icon = 'truck';
		/* translators: %s: amount still needed, e.g. $20.00. */
		$message = sprintf( esc_html__( "You're %s away from free shipping.", 'moc' ), '<strong>' . wc_price( $remaining ) . '</strong>' );
	} else {
		$icon    = 'check';
		$message = esc_html__( "You've unlocked free shipping.", 'moc' );
	}

	$html  = '<div class="moc-fsbar fsbar fsbar--' . esc_attr( $context ) . ( $remaining > 0 ? '' : ' is-unlocked' ) . '">';
	$html .= '<p id="' . esc_attr( $msg_id ) . '"><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-' . esc_attr( $icon ) . '"></use></svg><span>' . $message . '</span></p>'; // $message: esc_html__() text + wc_price() markup (escaped by WooCommerce).
	$html .= sprintf(
		'<div class="fsbar__track" role="progressbar" aria-labelledby="%1$s" aria-valuemin="0" aria-valuemax="%2$s" aria-valuenow="%3$s"><div class="fsbar__fill" style="width:%4$d%%"></div></div>',
		esc_attr( $msg_id ),
		esc_attr( wc_format_decimal( $threshold, 2 ) ),
		esc_attr( wc_format_decimal( min( $subtotal, $threshold ), 2 ) ),
		$percent
	);
	$html .= '</div>';
	return $html;
}

/**
 * Cart page slot (always present so the fragment can fill it after an AJAX update).
 *
 * @return string
 */
function moc_core_free_shipping_cart_slot() {
	return '<div class="moc-fsbar-slot moc-fsbar-slot--cart">' . moc_core_free_shipping_bar( 'cart' ) . '</div>';
}

/**
 * Print the bar above the cart table.
 *
 * @return void
 */
function moc_core_print_cart_free_shipping_bar() {
	echo moc_core_free_shipping_cart_slot(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts in moc_core_free_shipping_bar().
}
add_action( 'woocommerce_before_cart', 'moc_core_print_cart_free_shipping_bar', 5 );

/**
 * Print the compact bar in the mini-cart, above its buttons.
 *
 * @return void
 */
function moc_core_print_mini_free_shipping_bar() {
	echo moc_core_free_shipping_bar( 'mini' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts in moc_core_free_shipping_bar().
}
add_action( 'woocommerce_widget_shopping_cart_before_buttons', 'moc_core_print_mini_free_shipping_bar' );

/**
 * Cart page bar as an AJAX fragment.
 *
 * @param array $fragments Selector => HTML.
 * @return array
 */
function moc_core_free_shipping_fragment( $fragments ) {
	$fragments['div.moc-fsbar-slot--cart'] = moc_core_free_shipping_cart_slot();
	$fragments['div.moc-fsbar-slot--page'] = moc_core_shortcode_free_shipping_bar();
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'moc_core_free_shipping_fragment' );

/**
 * When free shipping is available, offer only that (and local pickup, if any).
 *
 * @param array $rates Package rates (WC_Shipping_Rate objects keyed by rate ID).
 * @return array
 */
function moc_core_hide_paid_shipping_when_free( $rates ) {
	if ( ! is_array( $rates ) ) {
		return $rates;
	}
	$free = array();
	foreach ( $rates as $rate_id => $rate ) {
		if ( $rate instanceof WC_Shipping_Rate && in_array( $rate->get_method_id(), array( 'free_shipping', 'local_pickup' ), true ) ) {
			$free[ $rate_id ] = $rate;
		}
	}
	$has_free = false;
	foreach ( $free as $rate ) {
		if ( 'free_shipping' === $rate->get_method_id() ) {
			$has_free = true;
		}
	}
	return $has_free ? $free : $rates;
}
add_filter( 'woocommerce_package_rates', 'moc_core_hide_paid_shipping_when_free', 100 );

/**
 * Show the free rate as an amount ("Free shipping: $0.00") so the totals read like a price.
 *
 * @param string           $label  Rate label HTML.
 * @param WC_Shipping_Rate $method Shipping rate.
 * @return string
 */
function moc_core_free_shipping_label( $label, $method ) {
	if ( $method instanceof WC_Shipping_Rate && 'free_shipping' === $method->get_method_id() && 0.0 === (float) $method->get_cost() ) {
		$label .= ': ' . wc_price( 0 );
	}
	return $label;
}
add_filter( 'woocommerce_cart_shipping_method_full_label', 'moc_core_free_shipping_label', 10, 2 );
