<?php
/**
 * Small hardening steps (SECURITY-AUDIT / QC-E2E):
 * - SEC-MOC-02: XML-RPC off (no system.multicall password guessing).
 * - SEC-002: no "generator" meta with the WordPress / WooCommerce version.
 * - SEC-003: the lost-password form answers the same way whether or not an account exists.
 *
 * `readme.html` is a core file: it is blocked on the hosting (RELEASE.md), not here.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

// SEC-MOC-02 – XML-RPC: refuse every request and expose no method.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );

/**
 * No X-Pingback header (it advertises xmlrpc.php).
 *
 * @param array $headers HTTP headers.
 * @return array
 */
function moc_core_no_pingback_header( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}
add_filter( 'wp_headers', 'moc_core_no_pingback_header' );

/**
 * SEC-002 – remove the version "generator" tags (WordPress in wp_head and feeds; WooCommerce adds its own
 * through the same `the_generator` / `get_the_generator_*` filters and `wp_head`).
 *
 * @return void
 */
function moc_core_remove_generator() {
	remove_action( 'wp_head', 'wp_generator' );
	if ( function_exists( 'wc_generator_tag' ) ) {
		remove_filter( 'get_the_generator_html', 'wc_generator_tag', 10 );
		remove_filter( 'get_the_generator_xhtml', 'wc_generator_tag', 10 );
	}
}
add_action( 'init', 'moc_core_remove_generator' );
add_filter( 'the_generator', '__return_empty_string', 99 );

/**
 * SEC-003 – lost password: when no account matches, act as if the email had been sent (same redirect to the
 * "check your email" screen as for a real account), so the form does not reveal which emails have an account.
 * Runs last on `lostpassword_post`, after other plugins had the chance to add their own errors. The nonce
 * was already checked by WooCommerce (`lost_password`) or by core before this hook fires.
 *
 * @param WP_Error      $errors    Errors so far.
 * @param WP_User|false $user_data Matching user, or false.
 * @return void
 */
function moc_core_lostpassword_same_answer( $errors, $user_data ) {
	if ( $user_data instanceof WP_User || ! ( $errors instanceof WP_Error ) || $errors->has_errors() ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the lost_password nonce before calling retrieve_password().
	if ( isset( $_POST['wc_reset_password'] ) && function_exists( 'wc_get_account_endpoint_url' ) ) {
		wp_safe_redirect( add_query_arg( 'reset-link-sent', 'true', wc_get_account_endpoint_url( 'lost-password' ) ) );
		exit;
	}

	if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
		wp_safe_redirect( add_query_arg( 'checkemail', 'confirm', wp_login_url() ) );
		exit;
	}
}
add_action( 'lostpassword_post', 'moc_core_lostpassword_same_answer', 999, 2 );

/**
 * Confirmation text that is true in both cases (account or not).
 *
 * @return string
 */
function moc_core_lost_password_confirmation() {
	return __( 'If an account matches the username or email address you entered, we have sent it a link to reset the password. It can take a few minutes to arrive – please check your spam folder too, and wait at least 10 minutes before asking for another link.', 'moc' );
}
add_filter( 'woocommerce_lost_password_confirmation_message', 'moc_core_lost_password_confirmation' );

/**
 * Notice on the confirmation screen: "Check your email." instead of "Password reset email has been sent."
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $domain      Text domain.
 * @return string
 */
function moc_core_lost_password_notice( $translation, $text, $domain ) {
	if ( 'woocommerce' === $domain && 'Password reset email has been sent.' === $text ) {
		return __( 'Check your email.', 'moc' );
	}
	return $translation;
}

/**
 * Attach the notice filter on the lost-password screen only.
 *
 * @return void
 */
function moc_core_lost_password_notice_init() {
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) {
		add_filter( 'gettext', 'moc_core_lost_password_notice', 10, 3 );
	}
}
add_action( 'template_redirect', 'moc_core_lost_password_notice_init' );
