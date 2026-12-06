<?php
/**
 * T23: Stripe (test mode) and PayPal Payments (sandbox) – safe local defaults.
 *
 * Run by seed/setup.sh with `wp eval-file` after both gateway plugins are active.
 * Idempotent: only writes a value that differs and prints one line per change. Deletes nothing.
 *
 * What this file does NOT do (by design):
 * - it never reads sites/moc-roastery/.env and never writes an API key, client id or secret;
 * - it never starts the Stripe "Connect" or PayPal onboarding flow and never calls Stripe/PayPal.
 * The site owner enters test/sandbox credentials by hand in WooCommerce → Settings → Payments
 * (see handoff/RELEASE.md). Without credentials neither gateway is offered at checkout and
 * Cash on delivery stays the default payment method.
 *
 * @package Moc_Roastery_Seed
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce is not active – run seed/setup.sh first.' );
}

/**
 * Merge keys into an array option; write only when something changed.
 *
 * @param string $name     Option name.
 * @param array  $settings Keys and values that must be set.
 * @return void
 */
function moc_seed_payments_merge( $name, array $settings ) {
	$current = get_option( $name, array() );
	$current = is_array( $current ) ? $current : array();
	$merged  = array_merge( $current, $settings );
	if ( $merged !== $current ) {
		update_option( $name, $merged );
		WP_CLI::log( sprintf( '• option %s: %s', $name, implode( ', ', array_keys( $settings ) ) ) );
	}
}

// 1) Stripe: test mode on. The gateway stays disabled until test keys exist; this file never touches the keys.
if ( is_plugin_active( 'woocommerce-gateway-stripe/woocommerce-gateway-stripe.php' ) ) {
	$moc_stripe     = get_option( 'woocommerce_stripe_settings', array() );
	$moc_stripe     = is_array( $moc_stripe ) ? $moc_stripe : array();
	$moc_stripe_has = ! empty( $moc_stripe['test_publishable_key'] ) && ! empty( $moc_stripe['test_secret_key'] );

	$moc_stripe_set = array( 'testmode' => 'yes' );
	if ( ! $moc_stripe_has ) {
		$moc_stripe_set['enabled'] = 'no';
	}
	moc_seed_payments_merge( 'woocommerce_stripe_settings', $moc_stripe_set );

	WP_CLI::log( 'stripe: test mode, ' . ( $moc_stripe_has ? 'test keys present (entered by the owner)' : 'no keys → gateway disabled (MANUAL: owner enters test keys)' ) );
} else {
	WP_CLI::warning( 'woocommerce-gateway-stripe is not active.' );
}

// 2) PayPal Payments: sandbox + manual connection (the owner pastes sandbox client id/secret; no partner onboarding).
// "stay_updated" off = no automatic feature roll-out and no "Working Capital" loan promotion notes.
if ( is_plugin_active( 'woocommerce-paypal-payments/woocommerce-paypal-payments.php' ) ) {
	moc_seed_payments_merge(
		'woocommerce-ppcp-data-common',
		array(
			'use_sandbox'           => true,
			'use_manual_connection' => true,
		)
	);
	moc_seed_payments_merge( 'woocommerce-ppcp-data-settings', array( 'stay_updated' => false ) );

	$moc_ppcp      = get_option( 'woocommerce-ppcp-data-common', array() );
	$moc_ppcp_conn = is_array( $moc_ppcp ) && ( ! empty( $moc_ppcp['merchant_connected'] ) || ! empty( $moc_ppcp['client_id'] ) );
	WP_CLI::log( 'paypal: sandbox, manual connection, ' . ( $moc_ppcp_conn ? 'merchant connected (by the owner)' : 'not connected → no PayPal button (MANUAL: owner enters sandbox credentials)' ) );
} else {
	WP_CLI::warning( 'woocommerce-paypal-payments is not active.' );
}

// Cash on delivery stays first in the gateway order: seed/setup-woo.php (T03) already merges cod = 0.
