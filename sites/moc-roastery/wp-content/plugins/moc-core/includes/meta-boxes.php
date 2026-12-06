<?php
/**
 * Brew-guide product meta (`moc_brew_*`): registration and the admin meta box.
 *
 * Six string meta keys on products, registered with a sanitize callback and an edit_post
 * auth callback (also exposed in the REST API). The meta box saves with a nonce, a
 * capability check, type checks and wp_unslash + sanitize (RV-201).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brew meta fields: key => label, multi-line flag, placeholder.
 *
 * @return array<string, array{label: string, multiline: bool, placeholder: string}>
 */
function moc_core_brew_fields() {
	return array(
		'moc_brew_method' => array(
			'label'       => __( 'Method', 'moc' ),
			'multiline'   => false,
			'placeholder' => __( 'V60 pour-over', 'moc' ),
		),
		'moc_brew_ratio'  => array(
			'label'       => __( 'Ratio', 'moc' ),
			'multiline'   => false,
			'placeholder' => __( '1:16 (15 g coffee to 240 g water)', 'moc' ),
		),
		'moc_brew_temp'   => array(
			'label'       => __( 'Water temperature', 'moc' ),
			'multiline'   => false,
			'placeholder' => __( '93 °C', 'moc' ),
		),
		'moc_brew_grind'  => array(
			'label'       => __( 'Grind', 'moc' ),
			'multiline'   => false,
			'placeholder' => __( 'Medium-fine, like table salt', 'moc' ),
		),
		'moc_brew_time'   => array(
			'label'       => __( 'Brew time', 'moc' ),
			'multiline'   => false,
			'placeholder' => __( '2:45 – 3:15', 'moc' ),
		),
		'moc_brew_steps'  => array(
			'label'       => __( 'Steps (one per line)', 'moc' ),
			'multiline'   => true,
			'placeholder' => __( "Rinse the filter\nBloom 30 s with 45 g water", 'moc' ),
		),
	);
}

/**
 * Sanitize a single-line brew value.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function moc_core_sanitize_brew_line( $value ) {
	return is_string( $value ) ? sanitize_text_field( $value ) : '';
}

/**
 * Sanitize the steps (keeps line breaks, drops empty lines).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function moc_core_sanitize_brew_steps( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$lines = array_filter( array_map( 'trim', explode( "\n", sanitize_textarea_field( $value ) ) ), 'strlen' );
	return implode( "\n", $lines );
}

/**
 * Only users who may edit the product may change its brew meta.
 *
 * @param bool   $allowed  Whether allowed (ignored).
 * @param string $meta_key Meta key.
 * @param int    $post_id  Post ID.
 * @return bool
 */
function moc_core_brew_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', (int) $post_id );
}

/**
 * Register the six meta keys on products.
 *
 * @return void
 */
function moc_core_register_brew_meta() {
	foreach ( moc_core_brew_fields() as $key => $field ) {
		register_post_meta(
			'product',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => $field['multiline'] ? 'moc_core_sanitize_brew_steps' : 'moc_core_sanitize_brew_line',
				'auth_callback'     => 'moc_core_brew_meta_auth',
			)
		);
	}
}
add_action( 'init', 'moc_core_register_brew_meta' );

/**
 * Add the "Brew guide" meta box to the product edit screen.
 *
 * @return void
 */
function moc_core_add_brew_meta_box() {
	add_meta_box( 'moc-brew-guide', __( 'Brew guide', 'moc' ), 'moc_core_render_brew_meta_box', 'product', 'normal', 'default' );
}
add_action( 'add_meta_boxes_product', 'moc_core_add_brew_meta_box' );

/**
 * Meta box markup.
 *
 * @param WP_Post $post Product post.
 * @return void
 */
function moc_core_render_brew_meta_box( $post ) {
	wp_nonce_field( 'moc_brew_save_' . $post->ID, 'moc_brew_nonce' );
	echo '<p>' . esc_html__( 'Shown as the "Brew guide" tab on the product page when at least one field is filled in.', 'moc' ) . '</p>';
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( moc_core_brew_fields() as $key => $field ) {
		$value = (string) get_post_meta( $post->ID, $key, true );
		echo '<tr><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
		if ( $field['multiline'] ) {
			printf( '<textarea class="large-text" rows="7" id="%1$s" name="%1$s" placeholder="%2$s">%3$s</textarea>', esc_attr( $key ), esc_attr( $field['placeholder'] ), esc_textarea( $value ) );
		} else {
			printf( '<input class="regular-text" type="text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s">', esc_attr( $key ), esc_attr( $value ), esc_attr( $field['placeholder'] ) );
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

/**
 * Save the meta box: nonce, autosave/revision guard, capability, type check, unslash, sanitize.
 *
 * @param int $post_id Product ID.
 * @return void
 */
function moc_core_save_brew_meta_box( $post_id ) {
	if ( ! isset( $_POST['moc_brew_nonce'] ) || ! is_string( $_POST['moc_brew_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['moc_brew_nonce'] ) ), 'moc_brew_save_' . $post_id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( moc_core_brew_fields() as $key => $field ) {
		if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
			continue;
		}
		$raw   = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized on the next line.
		$value = $field['multiline'] ? moc_core_sanitize_brew_steps( $raw ) : moc_core_sanitize_brew_line( $raw );
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post_product', 'moc_core_save_brew_meta_box' );
