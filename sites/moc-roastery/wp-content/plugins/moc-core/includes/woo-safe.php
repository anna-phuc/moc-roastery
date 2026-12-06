<?php
/**
 * Safe WooCommerce defaults for the local SQLite install.
 *
 * Switches off the parts of WooCommerce that are not needed for this shop and that either
 * run heavy MySQL-specific analytics queries or call remote services: WooCommerce Admin
 * (Home, Analytics, Marketing, onboarding), marketplace suggestions and usage tracking.
 * Uses filters only – the WooCommerce plugin itself is never edited. Order storage
 * (posts, HPOS off) is set by seed/setup.sh.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

// WooCommerce Admin (React screens, Analytics, Marketing hub, onboarding wizard, inbox notes).
add_filter( 'woocommerce_admin_disabled', '__return_true' );

// Marketplace suggestions and the extensions marketplace promotions.
add_filter( 'woocommerce_allow_marketplace_suggestions', '__return_false' );
add_filter( 'woocommerce_marketplace_suppress_promotions', '__return_true' );

// Usage tracking: always "no", whatever is stored.
add_filter( 'pre_option_woocommerce_allow_tracking', 'moc_core_option_no' );
add_filter( 'woocommerce_apply_user_tracking', '__return_false' );

// Remote logging to WooCommerce.com stays off.
add_filter( 'pre_option_woocommerce_feature_remote_logging_enabled', 'moc_core_option_no' );

/**
 * Return the option value "no" (used with pre_option_* filters).
 *
 * @return string
 */
function moc_core_option_no() {
	return 'no';
}

/**
 * SQLite only (the local install): the Stripe gateway's daily stale-lock cleanup
 * (`wc_stripe_option_lock_cleanup`, Action Scheduler) selects option rows with MySQL's SUBSTRING_INDEX(),
 * which SQLite does not have, so every run writes "WordPress database error" lines to debug.log.
 * No lock rows exist while Stripe is not connected; on SQLite the job runs with no callback and simply
 * completes. On a MySQL host (DB_ENGINE is not "sqlite") nothing changes.
 *
 * @return void
 */
function moc_core_skip_stripe_lock_cleanup_on_sqlite() {
	if ( ! defined( 'DB_ENGINE' ) || 'sqlite' !== DB_ENGINE || ! class_exists( 'WC_Stripe_Option_Lock' ) ) {
		return;
	}
	remove_action( WC_Stripe_Option_Lock::CLEANUP_ACTION, array( 'WC_Stripe_Option_Lock', 'cleanup_stale_locks' ), 10 );
}
add_action( 'init', 'moc_core_skip_stripe_lock_cleanup_on_sqlite' );
