<?php
/**
 * Inquiries (T18): private records created by the contact and newsletter forms.
 *
 * - Post type `moc_inquiry`: not public, no REST, not in the sitemap or search, cannot be created by hand;
 *   every capability maps to `manage_options` (personal data – administrators only, RV-203).
 * - Status `private`. Meta: `moc_inquiry_type` (contact|newsletter), `moc_name`, `moc_email`, `moc_topic`,
 *   `moc_message`, `moc_consent` (time the consent box was ticked).
 * - Admin: Type / Name / Email / Date columns, a Type filter and a read-only details box.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inquiry types and their admin labels.
 *
 * @return array<string,string>
 */
function moc_core_inquiry_types() {
	return array(
		'contact'    => __( 'Contact', 'moc' ),
		'newsletter' => __( 'Newsletter', 'moc' ),
	);
}

/**
 * Capabilities of `moc_inquiry`: every primitive capability maps to `manage_options`; nobody may create one by hand.
 * Meta caps (edit/read/delete one inquiry) are mapped by core onto these through map_meta_cap.
 *
 * @return array<string,string>
 */
function moc_core_inquiry_caps() {
	$admin = 'manage_options';

	return array(
		'edit_posts'             => $admin,
		'edit_others_posts'      => $admin,
		'edit_private_posts'     => $admin,
		'edit_published_posts'   => $admin,
		'publish_posts'          => $admin,
		'read_private_posts'     => $admin,
		'delete_posts'           => $admin,
		'delete_private_posts'   => $admin,
		'delete_published_posts' => $admin,
		'delete_others_posts'    => $admin,
		'create_posts'           => 'do_not_allow',
	);
}

/**
 * Register the `moc_inquiry` post type.
 *
 * @return void
 */
function moc_core_register_inquiry_type() {
	register_post_type(
		'moc_inquiry',
		array(
			'labels'              => array(
				'name'               => __( 'Inquiries', 'moc' ),
				'singular_name'      => __( 'Inquiry', 'moc' ),
				'menu_name'          => __( 'Inquiries', 'moc' ),
				'all_items'          => __( 'All inquiries', 'moc' ),
				'edit_item'          => __( 'Inquiry details', 'moc' ),
				'view_item'          => __( 'View inquiry', 'moc' ),
				'search_items'       => __( 'Search inquiries', 'moc' ),
				'not_found'          => __( 'No inquiries yet.', 'moc' ),
				'not_found_in_trash' => __( 'No inquiries in the trash.', 'moc' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => false,
			'menu_position'       => 57,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => false,
			'capability_type'     => array( 'moc_inquiry', 'moc_inquiries' ),
			'capabilities'        => moc_core_inquiry_caps(),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'moc_core_register_inquiry_type' );

/**
 * Keep inquiries out of the core sitemap (the type is not public anyway).
 *
 * @param array $post_types Post types in the sitemap.
 * @return array
 */
function moc_core_inquiry_sitemap( $post_types ) {
	unset( $post_types['moc_inquiry'] );
	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'moc_core_inquiry_sitemap' );

/**
 * A new inquiry is private data and changes no public page: do not let WP Super Cache (T25) empty the page cache.
 *
 * @param bool    $clear Whether WP Super Cache may clear the cache for this post.
 * @param WP_Post $post  Post being saved.
 * @return bool
 */
function moc_core_inquiry_keep_page_cache( $clear, $post ) {
	if ( $post instanceof WP_Post && 'moc_inquiry' === $post->post_type ) {
		return false;
	}
	return $clear;
}
add_filter( 'wp_super_cache_clear_post_cache', 'moc_core_inquiry_keep_page_cache', 10, 2 );

/**
 * Stored fields (meta key => label), in display order.
 *
 * @return array<string,string>
 */
function moc_core_inquiry_fields() {
	return array(
		'moc_inquiry_type' => __( 'Type', 'moc' ),
		'moc_name'         => __( 'Name', 'moc' ),
		'moc_email'        => __( 'Email', 'moc' ),
		'moc_topic'        => __( 'Topic', 'moc' ),
		'moc_message'      => __( 'Message', 'moc' ),
		'moc_consent'      => __( 'Consent given', 'moc' ),
		'moc_no_js'        => __( 'Sent without JavaScript', 'moc' ),
	);
}

/**
 * Create one private inquiry.
 *
 * @param string $type   contact|newsletter.
 * @param string $title  Admin title.
 * @param array  $fields Already sanitized values keyed by meta key (moc_name, moc_email, …).
 * @return int Post ID, 0 on failure.
 */
function moc_core_create_inquiry( $type, $title, $fields ) {
	if ( ! isset( moc_core_inquiry_types()[ $type ] ) ) {
		return 0;
	}

	$id = wp_insert_post(
		array(
			'post_type'      => 'moc_inquiry',
			'post_status'    => 'private',
			'post_title'     => $title,
			'post_author'    => 0,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	update_post_meta( $id, 'moc_inquiry_type', $type );
	$allowed = moc_core_inquiry_fields();
	foreach ( $fields as $key => $value ) {
		if ( ! isset( $allowed[ $key ] ) || 'moc_inquiry_type' === $key || '' === (string) $value ) {
			continue;
		}
		update_post_meta( $id, $key, $value );
	}
	// QC-LK-005: no time stamp came with the form (JavaScript off or blocked) – kept, but flagged.
	if ( function_exists( 'moc_core_form_no_js' ) && moc_core_form_no_js() ) {
		update_post_meta( $id, 'moc_no_js', 1 );
	}

	return (int) $id;
}

/**
 * Display value of one stored field (plain text; the caller escapes it).
 *
 * @param int    $post_id Inquiry ID.
 * @param string $key     Meta key.
 * @return string
 */
function moc_core_inquiry_value( $post_id, $key ) {
	$value = get_post_meta( $post_id, $key, true );

	if ( 'moc_inquiry_type' === $key ) {
		$types = moc_core_inquiry_types();
		return isset( $types[ $value ] ) ? $types[ $value ] : ( is_scalar( $value ) ? (string) $value : '' );
	}
	if ( 'moc_consent' === $key ) {
		return is_numeric( $value ) && $value ? wp_date( 'Y-m-d H:i', (int) $value ) : '';
	}
	if ( 'moc_no_js' === $key ) {
		return $value ? __( 'Yes – the time check could not run, honeypot and rate limit applied', 'moc' ) : '';
	}
	return is_scalar( $value ) ? (string) $value : '';
}

/**
 * Admin list columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function moc_core_inquiry_columns( $columns ) {
	return array(
		'cb'        => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
		'title'     => __( 'Inquiry', 'moc' ),
		'moc_type'  => __( 'Type', 'moc' ),
		'moc_name'  => __( 'Name', 'moc' ),
		'moc_email' => __( 'Email', 'moc' ),
		'date'      => __( 'Date', 'moc' ),
	);
}
add_filter( 'manage_moc_inquiry_posts_columns', 'moc_core_inquiry_columns' );

/**
 * Admin list cells.
 *
 * @param string $column  Column key.
 * @param int    $post_id Inquiry ID.
 * @return void
 */
function moc_core_inquiry_column( $column, $post_id ) {
	$map = array(
		'moc_type'  => 'moc_inquiry_type',
		'moc_name'  => 'moc_name',
		'moc_email' => 'moc_email',
	);
	if ( ! isset( $map[ $column ] ) ) {
		return;
	}

	$value = moc_core_inquiry_value( $post_id, $map[ $column ] );
	if ( 'moc_email' === $column && is_email( $value ) ) {
		printf( '<a href="%s">%s</a>', esc_url( 'mailto:' . $value ), esc_html( $value ) );
		return;
	}
	echo '' === $value ? '&mdash;' : esc_html( $value );
}
add_action( 'manage_moc_inquiry_posts_custom_column', 'moc_core_inquiry_column', 10, 2 );

/**
 * Type of the admin list filter ('' = all), type-checked and whitelisted.
 *
 * @return string
 */
function moc_core_inquiry_current_type() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
	if ( ! isset( $_GET['moc_type'] ) || ! is_string( $_GET['moc_type'] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
	$type = sanitize_key( wp_unslash( $_GET['moc_type'] ) );
	return isset( moc_core_inquiry_types()[ $type ] ) ? $type : '';
}

/**
 * "All types" filter above the admin list.
 *
 * @param string $post_type Current post type.
 * @return void
 */
function moc_core_inquiry_type_filter( $post_type ) {
	if ( 'moc_inquiry' !== $post_type ) {
		return;
	}
	$current = moc_core_inquiry_current_type();
	?>
	<label class="screen-reader-text" for="moc-type-filter"><?php esc_html_e( 'Filter by type', 'moc' ); ?></label>
	<select name="moc_type" id="moc-type-filter">
		<option value=""><?php esc_html_e( 'All types', 'moc' ); ?></option>
		<?php foreach ( moc_core_inquiry_types() as $key => $label ) : ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'moc_core_inquiry_type_filter' );

/**
 * Apply the Type filter to the admin list query.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function moc_core_inquiry_filter_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'moc_inquiry' !== $query->get( 'post_type' ) ) {
		return;
	}
	$type = moc_core_inquiry_current_type();
	if ( '' !== $type ) {
		$query->set( 'meta_key', 'moc_inquiry_type' );
		$query->set( 'meta_value', $type );
	}
}
add_action( 'pre_get_posts', 'moc_core_inquiry_filter_query' );

/**
 * Read-only details box on the inquiry screen.
 *
 * @return void
 */
function moc_core_inquiry_meta_box() {
	add_meta_box( 'moc-inquiry-details', __( 'Inquiry details', 'moc' ), 'moc_core_inquiry_meta_box_render', 'moc_inquiry', 'normal', 'high' );
}
add_action( 'add_meta_boxes_moc_inquiry', 'moc_core_inquiry_meta_box' );

/**
 * Render the details box (every value escaped, nothing editable).
 *
 * @param WP_Post $post Inquiry.
 * @return void
 */
function moc_core_inquiry_meta_box_render( $post ) {
	echo '<table class="widefat striped"><tbody>';
	foreach ( moc_core_inquiry_fields() as $key => $label ) {
		$value = moc_core_inquiry_value( $post->ID, $key );
		if ( '' === $value ) {
			continue;
		}
		printf(
			'<tr><th scope="row" style="width:12em">%s</th><td>%s</td></tr>',
			esc_html( $label ),
			nl2br( esc_html( $value ) )
		);
	}
	echo '</tbody></table>';
	echo '<p class="description">' . esc_html__( 'Sent through the site form. These details are read-only.', 'moc' ) . '</p>';
}
