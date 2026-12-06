<?php
/**
 * WP Super Cache add-on (T25): never serve or store a cached page for the local static export.
 *
 * Not loaded by moc-core itself. seed/plugins-config.php registers this file in the WP Super Cache
 * config (`$wpsc_plugins`), so WP Super Cache includes it in phase 1, before WordPress loads and before
 * a cached file is served. scripts/static-export.sh sends `X-Static-Export: 1`; the shared mu-plugin
 * then strips `?ver=` from assets. Without this file the export would receive normal cached pages,
 * and pages built for the export could be cached and shown to normal visitors.
 *
 * Only defines two constants, so it is harmless on any server.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

// Only on a local install (WP_ENVIRONMENT_TYPE = local): on a real host nobody can skip the cache with this header.
// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- runs before WordPress loads; only compared with a literal.
if ( defined( 'WP_ENVIRONMENT_TYPE' ) && 'local' === WP_ENVIRONMENT_TYPE && isset( $_SERVER['HTTP_X_STATIC_EXPORT'] ) && '1' === $_SERVER['HTTP_X_STATIC_EXPORT'] ) {
	if ( ! defined( 'WPSC_SERVE_DISABLED' ) ) {
		define( 'WPSC_SERVE_DISABLED', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WP Super Cache constant.
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- shared cache-plugin constant.
	}
}
