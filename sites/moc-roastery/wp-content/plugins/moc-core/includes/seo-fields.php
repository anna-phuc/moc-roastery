<?php
/**
 * SEO fields per page, post and product (QC-BACKEND BE-MOC-06; minor-fix brief A2).
 *
 * - Two post meta, registered for every public post type that prints a meta description (page, post, product):
 *   `moc_seo_title` (≤ 70 characters; the whole <title> when filled) and `moc_meta_description` (≤ 160; the key
 *   the site already used, so existing descriptions are kept). Both: single, shown in REST, sanitized, editable by
 *   users who can edit the post.
 * - A "SEO" meta box on the edit screen (block editor and the classic product editor) with a character counter;
 *   nonce + capability check on save. The two keys are hidden from the generic Custom Fields panel so they are
 *   saved in one place only.
 * - Empty field = the automatic value of seo.php (title "Page – Mộc Roastery", description from the excerpt or
 *   the content).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Longest SEO title, in characters.
 */
const MOC_CORE_SEO_TITLE_MAX = 70;

/**
 * Longest SEO description, in characters.
 */
const MOC_CORE_SEO_DESCRIPTION_MAX = 160;

/**
 * Post types with SEO fields.
 *
 * @return string[]
 */
function moc_core_seo_post_types() {
	/**
	 * Filter the post types that get the SEO fields.
	 *
	 * @param string[] $types Post types.
	 */
	return array_values( array_filter( (array) apply_filters( 'moc_core_seo_post_types', array( 'page', 'post', 'product' ) ), 'post_type_exists' ) );
}

/**
 * Field definitions: meta key => [label, max length].
 *
 * @return array<string, array{0: string, 1: int}>
 */
function moc_core_seo_fields() {
	return array(
		'moc_seo_title'        => array( __( 'SEO title', 'moc' ), MOC_CORE_SEO_TITLE_MAX ),
		'moc_meta_description' => array( __( 'Meta description', 'moc' ), MOC_CORE_SEO_DESCRIPTION_MAX ),
	);
}

/**
 * Plain one-line text cut to $max characters.
 *
 * @param mixed $value Value.
 * @param int   $max   Maximum length.
 * @return string
 */
function moc_core_seo_clean( $value, $max ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	return trim( mb_substr( sanitize_text_field( $value ), 0, $max ) );
}

/**
 * Sanitize callback of `moc_seo_title`.
 *
 * @param mixed $value Value.
 * @return string
 */
function moc_core_sanitize_seo_title( $value ) {
	return moc_core_seo_clean( $value, MOC_CORE_SEO_TITLE_MAX );
}

/**
 * Sanitize callback of `moc_meta_description`.
 *
 * @param mixed $value Value.
 * @return string
 */
function moc_core_sanitize_seo_description( $value ) {
	return moc_core_seo_clean( $value, MOC_CORE_SEO_DESCRIPTION_MAX );
}

/**
 * Only users who can edit the post may change its SEO fields (REST and meta API).
 *
 * @param bool   $allowed  Default.
 * @param string $meta_key Meta key.
 * @param int    $post_id  Post ID.
 * @return bool
 */
function moc_core_seo_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', (int) $post_id );
}

/**
 * Register the two meta for every SEO post type.
 *
 * @return void
 */
function moc_core_register_seo_meta() {
	$callbacks = array(
		'moc_seo_title'        => 'moc_core_sanitize_seo_title',
		'moc_meta_description' => 'moc_core_sanitize_seo_description',
	);
	foreach ( moc_core_seo_post_types() as $type ) {
		foreach ( moc_core_seo_fields() as $key => $field ) {
			register_post_meta(
				$type,
				$key,
				array(
					'type'              => 'string',
					'description'       => $field[0],
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => $callbacks[ $key ],
					'auth_callback'     => 'moc_core_seo_meta_auth',
				)
			);
		}
	}
}
add_action( 'init', 'moc_core_register_seo_meta', 20 );

/**
 * Keep the SEO keys out of the generic Custom Fields panel (edited in the SEO box only).
 *
 * @param bool   $is_protected Default.
 * @param string $meta_key     Meta key.
 * @return bool
 */
function moc_core_seo_protected_meta( $is_protected, $meta_key ) {
	return isset( moc_core_seo_fields()[ $meta_key ] ) ? true : $is_protected;
}
add_filter( 'is_protected_meta', 'moc_core_seo_protected_meta', 10, 2 );

/**
 * SEO meta box.
 *
 * @return void
 */
function moc_core_seo_meta_box() {
	add_meta_box( 'moc-seo', __( 'SEO', 'moc' ), 'moc_core_seo_meta_box_html', moc_core_seo_post_types(), 'normal', 'low' );
}
add_action( 'add_meta_boxes', 'moc_core_seo_meta_box' );

/**
 * Print the SEO box.
 *
 * @param WP_Post $post Post.
 * @return void
 */
function moc_core_seo_meta_box_html( $post ) {
	wp_nonce_field( 'moc_core_seo_save', 'moc_seo_nonce' );
	$auto_title = get_the_title( $post ) . ' – ' . get_bloginfo( 'name' );
	$auto_desc  = function_exists( 'moc_core_post_description' ) ? moc_core_truncate( moc_core_post_description( $post ) ) : '';
	?>
	<p><?php esc_html_e( 'Leave a field empty to use the automatic value shown in grey.', 'moc' ); ?></p>
	<?php
	foreach ( moc_core_seo_fields() as $key => $field ) :
		$id    = 'moc-seo-' . $key;
		$value = (string) get_post_meta( $post->ID, $key, true );
		$auto  = 'moc_seo_title' === $key ? $auto_title : $auto_desc;
		?>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $field[0] ); ?></strong></label><br>
			<?php if ( 'moc_seo_title' === $key ) : ?>
				<input type="text" class="large-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" maxlength="<?php echo (int) $field[1]; ?>" placeholder="<?php echo esc_attr( $auto ); ?>" data-moc-count="<?php echo esc_attr( $id . '-count' ); ?>" aria-describedby="<?php echo esc_attr( $id . '-count' ); ?>">
			<?php else : ?>
				<textarea class="large-text" rows="3" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" maxlength="<?php echo (int) $field[1]; ?>" placeholder="<?php echo esc_attr( $auto ); ?>" data-moc-count="<?php echo esc_attr( $id . '-count' ); ?>" aria-describedby="<?php echo esc_attr( $id . '-count' ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			<?php endif; ?>
			<span class="description" id="<?php echo esc_attr( $id . '-count' ); ?>" data-max="<?php echo (int) $field[1]; ?>">
				<?php
				/* translators: 1: characters typed, 2: maximum. */
				echo esc_html( sprintf( __( '%1$d / %2$d characters', 'moc' ), mb_strlen( $value ), $field[1] ) );
				?>
			</span>
		</p>
		<?php
	endforeach;
}

/**
 * Character counter of the SEO box.
 *
 * @param string $hook Admin page.
 * @return void
 */
function moc_core_seo_admin_script( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, moc_core_seo_post_types(), true ) ) {
		return;
	}
	wp_enqueue_script( 'moc-seo-box', plugins_url( 'assets/js/seo-box.js', MOC_CORE_FILE ), array( 'wp-i18n' ), MOC_CORE_VERSION, true );
	wp_set_script_translations( 'moc-seo-box', 'moc', MOC_CORE_DIR . 'languages' );
}
add_action( 'admin_enqueue_scripts', 'moc_core_seo_admin_script' );

/**
 * Save the SEO box (classic form post and the block editor's meta box request).
 *
 * @param int $post_id Post ID.
 * @return void
 */
function moc_core_seo_save( $post_id ) {
	$nonce = isset( $_POST['moc_seo_nonce'] ) && is_string( $_POST['moc_seo_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['moc_seo_nonce'] ) ) : '';
	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'moc_core_seo_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! in_array( get_post_type( $post_id ), moc_core_seo_post_types(), true ) ) {
		return;
	}
	foreach ( moc_core_seo_fields() as $key => $field ) {
		if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
			continue;
		}
		$value = moc_core_seo_clean( wp_unslash( $_POST[ $key ] ), $field[1] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in moc_core_seo_clean().
		if ( '' === $value && ! metadata_exists( 'post', $post_id, $key ) ) {
			continue;
		}
		update_post_meta( $post_id, $key, $value );
	}
}
add_action( 'save_post', 'moc_core_seo_save' );

/**
 * SEO field of the current view (singular post, the Shop page, the static front page), or ''.
 *
 * @param string $key Meta key.
 * @return string
 */
function moc_core_seo_view_field( $key ) {
	$id = 0;
	if ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
		$id = (int) wc_get_page_id( 'shop' );
	} elseif ( is_singular( moc_core_seo_post_types() ) ) {
		$id = (int) get_queried_object_id();
	}
	if ( $id <= 0 ) {
		return '';
	}
	$value = get_post_meta( $id, $key, true );
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * <title>: the SEO title when one is filled in (the whole title, site name not added).
 *
 * @param string $title Title ('' = WordPress builds it).
 * @return string
 */
function moc_core_seo_document_title( $title ) {
	$custom = moc_core_seo_view_field( 'moc_seo_title' );
	return '' !== $custom ? $custom : $title;
}
add_filter( 'pre_get_document_title', 'moc_core_seo_document_title', 20 );
