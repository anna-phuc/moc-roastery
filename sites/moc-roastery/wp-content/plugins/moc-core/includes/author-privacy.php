<?php
/**
 * Author archive privacy (SEC-MOC-01): no archive for accounts without public content,
 * and no ?author=N redirect that would reveal a login name. Same logic as xdj-core.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post types that count as public authorship.
 *
 * @return string[]
 */
function moc_core_author_post_types() {
	return array( 'post', 'page', 'product' );
}

/**
 * Send a 404 for author archives that should not exist.
 *
 * - /?author=N (query string): always 404, so the canonical redirect to
 *   /author/<login>/ never runs and user IDs cannot be enumerated.
 * - /author/<slug>/: 404 when the user has no published post, page or product
 *   (for example the administrator account).
 *
 * Runs before redirect_canonical() (priority 10 on the same hook).
 *
 * @return void
 */
function moc_core_author_archive_404() {
	if ( is_admin() || ! is_author() ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of a public query var.
	$by_id = isset( $_GET['author'] );

	$author = get_queried_object();
	$hide   = $by_id || ! ( $author instanceof WP_User );

	if ( ! $hide ) {
		$hide = 0 === (int) count_user_posts( $author->ID, moc_core_author_post_types(), true );
	}

	if ( ! $hide ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	remove_action( 'template_redirect', 'redirect_canonical' );
}
add_action( 'template_redirect', 'moc_core_author_archive_404', 1 );
