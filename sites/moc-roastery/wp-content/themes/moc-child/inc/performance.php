<?php
/**
 * Front-end weight (T25): drop assets this design never uses, keep the rest out of the critical path.
 *
 * - No emoji detection script (system emoji are fine).
 * - jQuery in the footer and without jquery-migrate (WooCommerce 11 and Storefront 4.6 do not need it).
 * - Storefront parts the custom header/footer replaced: header-cart and handheld-footer-bar scripts,
 *   WooCommerce Brands styles/script (no brands are used).
 * - wc-cart-fragments: the header mini-cart is rendered on the server, AJAX add-to-cart returns fresh
 *   fragments, and WP Super Cache never serves a cached page to a visitor with a WooCommerce cart or
 *   session cookie (seed/plugins-config.php) – so the extra request on every page view is not needed.
 * - Storefront block styles only where the content has blocks; the icon font CSS is loaded without
 *   blocking rendering (icons are decorative: notices, breadcrumb home icon).
 * - PayPal Payments front-end assets only once a PayPal account is connected (by the owner).
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Emoji detection script and styles: not used.
 *
 * @return void
 */
function moc_child_disable_emoji() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'moc_child_disable_emoji' );

/**
 * Front end only (wp_enqueue_scripts never runs in wp-admin): jQuery without migrate, printed in the footer.
 *
 * @return void
 */
function moc_child_lighter_jquery() {
	$scripts = wp_scripts();
	if ( ! isset( $scripts->registered['jquery'] ) ) {
		return;
	}
	$scripts->registered['jquery']->deps = array_values( array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) ) );
	// WooCommerce prints its own scripts in <head> with `defer`; a deferred jQuery keeps the order and
	// stops blocking the first paint. WordPress drops the attribute by itself when a dependent script
	// is not deferrable (e.g. it has an inline "after" script), so nothing runs before jQuery.
	// underscore + wp-util are pulled into <head> by the deferred variation script on product pages.
	foreach ( array( 'jquery-core', 'underscore', 'wp-util' ) as $handle ) {
		$scripts->add_data( $handle, 'strategy', 'defer' );
	}
}
add_action( 'wp_enqueue_scripts', 'moc_child_lighter_jquery', 1 );

/**
 * Is a PayPal account connected in PayPal Payments? (Read only; the owner connects it in wp-admin.)
 *
 * @return bool
 */
function moc_child_paypal_connected() {
	$common = get_option( 'woocommerce-ppcp-data-common', array() );
	return is_array( $common ) && ( ! empty( $common['merchant_connected'] ) || ! empty( $common['client_id'] ) );
}

/**
 * Dequeue unused scripts and styles (after Storefront, WooCommerce and the gateways enqueue theirs).
 *
 * @return void
 */
function moc_child_dequeue_unused() {
	$scripts = array( 'storefront-header-cart', 'storefront-handheld-footer-bar', 'storefront-woocommerce-brands', 'wc-cart-fragments' );
	$styles  = array( 'storefront-woocommerce-brands-style' );

	$woo_page = function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );
	if ( $woo_page || is_front_page() || ! is_singular() || ! has_blocks( get_post() ) ) {
		$styles[] = 'storefront-gutenberg-blocks';
	}

	if ( ! moc_child_paypal_connected() ) {
		foreach ( wp_scripts()->queue as $handle ) {
			if ( 0 === strpos( $handle, 'wc-ppcp' ) || 0 === strpos( $handle, 'ppcp' ) ) {
				$scripts[] = $handle;
			}
		}
		foreach ( wp_styles()->queue as $handle ) {
			if ( 0 === strpos( $handle, 'wc-ppcp' ) || 0 === strpos( $handle, 'ppcp' ) ) {
				$styles[] = $handle;
			}
		}
	}

	foreach ( $scripts as $handle ) {
		wp_dequeue_script( $handle );
	}
	foreach ( $styles as $handle ) {
		wp_dequeue_style( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'moc_child_dequeue_unused', 999 );

/**
 * Storefront's icon font CSS (80 KB, plus an 80 KB Font Awesome font) only draws small decorative glyphs here:
 * breadcrumb chevrons, pagination arrows, the gallery zoom icon and the password eye. It is added after the
 * window `load` event so it never competes with the CSS, fonts and images of the first view (T25).
 *
 * The <link> is printed inside a <noscript> at its usual place in <head> (visitors without JavaScript get it
 * as before); moc_child_late_styles_script() inserts the same <link> right before that <noscript>, so the
 * cascade order with the other stylesheets does not change. Boxes that the late rules size are repeated in
 * main.css (breadcrumb separator), so nothing moves when the file arrives.
 *
 * @param string $tag    Link tag.
 * @param string $handle Style handle.
 * @return string
 */
function moc_child_async_styles( $tag, $handle ) {
	if ( 'storefront-icons' !== $handle || is_admin() ) {
		return $tag;
	}
	if ( ! preg_match( "/href=(['\"])([^'\"]+)\\1/", $tag, $href ) ) {
		return $tag;
	}
	return sprintf(
		'<noscript class="moc-late-css" data-href="%1$s">%2$s</noscript>' . "\n",
		esc_attr( html_entity_decode( $href[2], ENT_QUOTES ) ),
		trim( $tag )
	);
}
add_filter( 'style_loader_tag', 'moc_child_async_styles', 10, 2 );

/**
 * After `load` and the first paint: turn each <noscript class="moc-late-css"> into a stylesheet <link> at the same place.
 *
 * @return void
 */
function moc_child_late_styles_script() {
	if ( is_admin() ) {
		return;
	}
	// Runs once both `load` and the first contentful paint have happened (on a fast connection `load` can fire
	// before the first paint); 3 s after `load` at the latest, for browsers without paint timing.
	$js = '(function(){var d=0,p=0,o=0;function r(){if(d)return;d=1;document.querySelectorAll("noscript.moc-late-css").forEach(function(n){var l=document.createElement("link");l.rel="stylesheet";l.href=n.getAttribute("data-href");n.parentNode.insertBefore(l,n);});}function g(){if(p&&o)setTimeout(r,0);}addEventListener("load",function(){o=1;g();setTimeout(r,3000);});try{new PerformanceObserver(function(x){if(x.getEntriesByName("first-contentful-paint").length){p=1;g();}}).observe({type:"paint",buffered:true});}catch(e){p=1;}})();';
	wp_print_inline_script_tag( $js, array( 'id' => 'moc-late-css' ) );
}
add_action( 'wp_footer', 'moc_child_late_styles_script', 99 );

/**
 * Product gallery: only the main image loads with the page (it is the LCP, eager + fetchpriority high from
 * WooCommerce/WordPress); the other slides sit outside the slider's visible box until chosen, so they load lazily.
 *
 * @param array $params     Attributes for wp_get_attachment_image().
 * @param int   $attachment Attachment ID.
 * @param mixed $size       Image size.
 * @param bool  $main_image Whether this is the main (first) image.
 * @return array
 */
function moc_child_gallery_image_params( $params, $attachment = 0, $size = '', $main_image = false ) {
	if ( ! $main_image && is_array( $params ) ) {
		$params['loading'] = 'lazy';
	}
	return $params;
}
add_filter( 'woocommerce_gallery_image_html_attachment_image_params', 'moc_child_gallery_image_params', 10, 4 );

/**
 * Product cards that fade in on scroll (home best sellers, related products – see
 * moc_child_card_reveal_class()) are never part of the first view: their images load lazily. Cards of the
 * Shop/category grid are left to WordPress (the first ones stay eager, the first one is the LCP).
 *
 * @param bool|null $on Set (true/false) from the loop hooks; null to read.
 * @return bool
 */
function moc_child_lazy_card_flag( $on = null ) {
	static $flag = false;
	if ( null !== $on ) {
		$flag = (bool) $on;
	}
	return $flag;
}

/**
 * Loop item: turn the flag on just before the card image when the card reveals.
 *
 * @return void
 */
function moc_child_lazy_card_start() {
	// The empty cart shows its best sellers near the top on wide screens: leave those to WordPress.
	$cart = function_exists( 'is_cart' ) && is_cart();
	moc_child_lazy_card_flag( ! $cart && function_exists( 'moc_child_card_reveal_class' ) && '' !== moc_child_card_reveal_class() );
}
add_action( 'woocommerce_before_shop_loop_item_title', 'moc_child_lazy_card_start', 9 );

/**
 * Loop item: flag off right after the card image.
 *
 * @return void
 */
function moc_child_lazy_card_end() {
	moc_child_lazy_card_flag( false );
}
add_action( 'woocommerce_before_shop_loop_item_title', 'moc_child_lazy_card_end', 11 );

/**
 * Lazy attributes for the image of a revealing card.
 *
 * @param array $attr Image attributes.
 * @return array
 */
function moc_child_lazy_card_image( $attr ) {
	if ( moc_child_lazy_card_flag() && is_array( $attr ) ) {
		$attr['loading'] = 'lazy';
		unset( $attr['fetchpriority'] );
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'moc_child_lazy_card_image', 20 );
