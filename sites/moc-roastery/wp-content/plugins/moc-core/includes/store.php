<?php
/**
 * Store behaviour that is not a stored setting.
 *
 * The shop is based in Da Lat (store address, set by seed/setup-woo.php) but most demo
 * customers are in the United States, so a new visitor's default location is the US:
 * the cart shows the US shipping rate and checkout preselects "United States (US)".
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default customer location for visitors without an address.
 *
 * @return string Country code.
 */
function moc_core_default_customer_location() {
	return 'US';
}
add_filter( 'woocommerce_customer_default_location', 'moc_core_default_customer_location' );
