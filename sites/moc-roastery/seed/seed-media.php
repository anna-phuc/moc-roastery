<?php
/**
 * Mộc Roastery – fictional author + image library (run by seed/seed.sh with `wp eval-file`).
 *
 * Usage: wp eval-file seed-media.php <path to data/images.json> <path to seed/images>
 *
 * - User `linh.pham` (role author, random password that is never printed) owns every public item,
 *   so the admin login never appears in /author/<login>/ URLs.
 * - Every image listed in images.json is imported once into the media library (key `img-<name>`),
 *   with its title and alt text; later runs only update a changed title/alt. Nothing is deleted.
 *
 * @package Moc_Roastery_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/lib.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$moc_media_args = isset( $args ) && is_array( $args ) ? $args : array();
$moc_media_data = moc_seed_json( isset( $moc_media_args[0] ) ? (string) $moc_media_args[0] : '' );
$moc_media_dir  = isset( $moc_media_args[1] ) ? rtrim( (string) $moc_media_args[1], '/' ) : '';
if ( '' === $moc_media_dir || ! is_dir( $moc_media_dir ) ) {
	WP_CLI::error( 'Pass the path to seed/images as the second argument.' );
}

/*
 * 1) Fictional author.
 */
$moc_author = $moc_media_data['author'];
$moc_user   = get_user_by( 'login', $moc_author['login'] );
$moc_fields = array(
	'first_name'   => $moc_author['first_name'],
	'last_name'    => $moc_author['last_name'],
	'display_name' => $moc_author['display_name'],
	'nickname'     => $moc_author['display_name'],
	'description'  => $moc_author['description'],
);
if ( ! $moc_user ) {
	$moc_uid = wp_insert_user(
		$moc_fields + array(
			'user_login' => $moc_author['login'],
			'user_email' => $moc_author['email'],
			'user_pass'  => wp_generate_password( 32, true, true ),
			'role'       => 'author',
		)
	);
	if ( is_wp_error( $moc_uid ) ) {
		WP_CLI::error( $moc_uid->get_error_message() );
	}
	moc_seed_count( 'created' );
	WP_CLI::log( sprintf( '• user %s created (#%d, role author)', $moc_author['login'], $moc_uid ) );
} else {
	$moc_changed = array();
	foreach ( $moc_fields as $moc_field => $moc_value ) {
		if ( (string) $moc_user->$moc_field !== (string) $moc_value ) {
			$moc_changed[ $moc_field ] = $moc_value;
		}
	}
	if ( ! in_array( 'author', (array) $moc_user->roles, true ) ) {
		$moc_changed['role'] = 'author';
	}
	if ( $moc_changed ) {
		wp_update_user( $moc_changed + array( 'ID' => $moc_user->ID ) );
		moc_seed_count( 'updated' );
		WP_CLI::log( sprintf( '• user %s updated', $moc_author['login'] ) );
	} else {
		moc_seed_count( 'unchanged' );
	}
}
$moc_author_id = moc_seed_author_id( $moc_author['login'] );

/*
 * 2) Images.
 */
foreach ( $moc_media_data['images'] as $moc_img ) {
	$moc_path = $moc_media_dir . '/' . $moc_img['file'];
	$moc_name = pathinfo( $moc_img['file'], PATHINFO_FILENAME );
	$moc_key  = 'img-' . $moc_name;
	$moc_id   = moc_seed_find( $moc_key, 'attachment' );

	if ( ! $moc_id ) {
		if ( ! is_readable( $moc_path ) ) {
			WP_CLI::error( sprintf( 'Image file missing: %s', $moc_img['file'] ) );
		}
		// media_handle_sideload() moves the file it is given, so it gets a temporary copy.
		$moc_tmp = wp_tempnam( basename( $moc_path ) );
		if ( ! $moc_tmp || ! copy( $moc_path, $moc_tmp ) ) {
			WP_CLI::error( sprintf( 'Could not copy %s to a temporary file.', $moc_img['file'] ) );
		}
		$moc_id = media_handle_sideload(
			array(
				'name'     => basename( $moc_path ),
				'tmp_name' => $moc_tmp,
			),
			0,
			$moc_img['title'],
			array(
				'post_author'  => $moc_author_id,
				'post_title'   => $moc_img['title'],
				'post_content' => '',
			)
		);
		if ( is_wp_error( $moc_id ) ) {
			WP_CLI::error( sprintf( '%s: %s', $moc_img['file'], $moc_id->get_error_message() ) );
		}
		update_post_meta( $moc_id, 'moc_seed_key', $moc_key );
		update_post_meta( $moc_id, '_wp_attachment_image_alt', $moc_img['alt'] );
		moc_seed_count( 'created' );
		WP_CLI::log( sprintf( '• image %s imported (#%d)', $moc_img['file'], $moc_id ) );
		continue;
	}

	$moc_post    = get_post( $moc_id );
	$moc_changed = false;
	if ( $moc_post->post_title !== $moc_img['title'] || (int) $moc_post->post_author !== $moc_author_id ) {
		wp_update_post(
			array(
				'ID'          => $moc_id,
				'post_title'  => $moc_img['title'],
				'post_author' => $moc_author_id,
			)
		);
		$moc_changed = true;
	}
	if ( get_post_meta( $moc_id, '_wp_attachment_image_alt', true ) !== $moc_img['alt'] ) {
		update_post_meta( $moc_id, '_wp_attachment_image_alt', $moc_img['alt'] );
		$moc_changed = true;
	}
	moc_seed_count( $moc_changed ? 'updated' : 'unchanged' );
	if ( $moc_changed ) {
		WP_CLI::log( sprintf( '• image %s updated (#%d)', $moc_img['file'], $moc_id ) );
	}
}

moc_seed_summary( 'Author and images' );
