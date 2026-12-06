<?php
/**
 * Mộc Roastery – shared helpers for the seed scripts (loaded by the files run with `wp eval-file`).
 *
 * Every seeded post (attachment, product, page) carries the meta `moc_seed_key`; lookups use that key,
 * users are matched by login. Nothing here deletes anything.
 *
 * @package Moc_Roastery_Seed
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'moc_seed_count' ) ) {
	return;
}

/**
 * Count one seed action and/or return the totals.
 *
 * @param string $action created|updated|unchanged, or '' to only read.
 * @return array<string,int>
 */
function moc_seed_count( $action = '' ) {
	static $counts = array(
		'created'   => 0,
		'updated'   => 0,
		'unchanged' => 0,
		'kept'      => 0,
	);
	if ( '' !== $action ) {
		++$counts[ $action ];
	}
	return $counts;
}

/**
 * Print the totals of this run.
 *
 * @param string $label Step label.
 * @return void
 */
function moc_seed_summary( $label ) {
	$c = moc_seed_count();
	WP_CLI::success( sprintf( '%s: %d created, %d updated, %d unchanged, %d kept (edited in wp-admin).', $label, $c['created'], $c['updated'], $c['unchanged'], $c['kept'] ) );
}

/**
 * Read and decode a JSON data file, or stop.
 *
 * @param string $file Path.
 * @return array
 */
function moc_seed_json( $file ) {
	if ( '' === $file || ! is_readable( $file ) ) {
		WP_CLI::error( sprintf( 'Data file not found: %s', $file ) );
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local seed file.
	$data = json_decode( (string) file_get_contents( $file ), true );
	if ( ! is_array( $data ) ) {
		WP_CLI::error( sprintf( '%s is not valid JSON: %s', basename( $file ), json_last_error_msg() ) );
	}
	return $data;
}

/**
 * Find a seeded post by its seed key (any status, trash included).
 *
 * @param string $key       Seed key.
 * @param string $post_type Post type (or 'any').
 * @return int Post ID or 0.
 */
function moc_seed_find( $key, $post_type ) {
	$ids = get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future', 'inherit', 'trash' ),
			'meta_key'         => 'moc_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- one-off seed lookup.
			'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value -- one-off seed lookup.
			'fields'           => 'ids',
			'posts_per_page'   => 1,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * User ID of the fictional author who owns public content, or stop.
 *
 * @param string $login Login.
 * @return int
 */
function moc_seed_author_id( $login = 'linh.pham' ) {
	$user = get_user_by( 'login', $login );
	if ( ! $user ) {
		WP_CLI::error( sprintf( 'User %s not found – run the media step of seed.sh first.', $login ) );
	}
	return (int) $user->ID;
}

/**
 * Attachment ID of a seeded image, from its file name without extension (e.g. "bag-da-lat-honey").
 *
 * @param string $name Image name.
 * @param bool   $required Stop when the image is missing.
 * @return int
 */
function moc_seed_image_id( $name, $required = true ) {
	if ( '' === $name ) {
		return 0;
	}
	$id = moc_seed_find( 'img-' . $name, 'attachment' );
	if ( ! $id && $required ) {
		WP_CLI::error( sprintf( 'Image %s is not imported – run the media step of seed.sh first.', $name ) );
	}
	return $id;
}

/**
 * Values from Site settings (BE-MOC-R3-01; pages, product and category descriptions): {{token:key}} → the token
 * the editors save, <span class="moc-token" data-moc-token="key">current value</span> (moc-core,
 * includes/setting-tokens.php).
 * {{token:free_shipping_threshold@Zone name}} = the free shipping minimum of one shipping zone.
 *
 * @param string $text Text or HTML.
 * @return string
 */
function moc_seed_tokens( $text ) {
	if ( false === strpos( $text, '{{token:' ) ) {
		return $text;
	}
	if ( ! function_exists( 'moc_core_setting_token_html' ) ) {
		WP_CLI::error( 'moc-core (setting-tokens.php) is not loaded – activate moc-core first.' );
	}
	return (string) preg_replace_callback(
		'/\{\{token:([a-z0-9_]+)(?:@([^}]+))?\}\}/',
		function ( $m ) {
			$key = $m[1];
			if ( ! empty( $m[2] ) ) {
				$zone_id = null;
				foreach ( moc_core_free_shipping_zone_minimums() as $id => $zone ) {
					if ( 0 === strcasecmp( trim( $m[2] ), $zone['name'] ) ) {
						$zone_id = (int) $id;
					}
				}
				if ( null === $zone_id ) {
					WP_CLI::error( sprintf( 'Seed token %s: no shipping zone "%s" with a Free shipping minimum.', $m[0], $m[2] ) );
				}
				$key = MOC_CORE_TOKEN_ZONE_PREFIX . $zone_id;
			}
			$html = moc_core_setting_token_html( $key );
			if ( '' === $html ) {
				WP_CLI::error( sprintf( 'Seed token %s: unknown value.', $m[0] ) );
			}
			return $html;
		},
		$text
	);
}

/**
 * Seeded text with tokens vs. the saved text: equal when the saved text, with every token refreshed to its
 * current value, is the wanted text – a value changed in Site settings since the last seed is not a change
 * (editor and front end always show the current value).
 *
 * @param string $saved  Saved text.
 * @param string $wanted Text from moc_seed_tokens().
 * @return bool
 */
function moc_seed_same_tokens( $saved, $wanted ) {
	$saved = (string) $saved;
	if ( $saved === $wanted ) {
		return true;
	}
	return function_exists( 'moc_core_refresh_setting_tokens' ) && moc_core_refresh_setting_tokens( $saved ) === $wanted;
}
