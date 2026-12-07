<?php
/**
 * Shop and product archive layout (T12/T13): filter sidebar, sort, status + chips, results
 * region, empty state. Uses WooCommerce/Storefront hooks only (no archive-product.php override).
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the shop layout wrapper is open (closed once in woocommerce_after_main_content).
 *
 * @param bool|null $set New state.
 * @return bool
 */
function moc_child_shop_open_state( $set = null ) {
	static $open = false;
	if ( null !== $set ) {
		$open = (bool) $set;
	}
	return $open;
}

/**
 * Replace Storefront's sorting bars (sort select, result count, top pagination) by the filter
 * layout; keep the bottom pagination. Runs on `wp` because Storefront adds its hooks after
 * the child theme's functions.php has loaded.
 *
 * @return void
 */
function moc_child_shop_hooks() {
	if ( ! function_exists( 'moc_core_shop_filter_is_listing' ) ) {
		return;
	}
	remove_action( 'woocommerce_before_shop_loop', 'storefront_sorting_wrapper', 9 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 10 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'storefront_woocommerce_pagination', 30 );
	remove_action( 'woocommerce_before_shop_loop', 'storefront_sorting_wrapper_close', 31 );
	remove_action( 'woocommerce_after_shop_loop', 'storefront_sorting_wrapper', 9 );
	remove_action( 'woocommerce_after_shop_loop', 'woocommerce_catalog_ordering', 10 );
	remove_action( 'woocommerce_after_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_after_shop_loop', 'storefront_sorting_wrapper_close', 31 );
	remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );

	add_action( 'woocommerce_shop_loop_header', 'moc_child_shop_open', 20 );
	add_action( 'woocommerce_no_products_found', 'moc_child_shop_empty', 10 );
	add_action( 'woocommerce_after_main_content', 'moc_child_shop_close', 5 );
}
add_action( 'wp', 'moc_child_shop_hooks', 20 );

/**
 * Open the layout: filters, sort, status, chips, results region.
 *
 * @return void
 */
function moc_child_shop_open() {
	if ( moc_child_shop_open_state() || ! moc_core_shop_filter_is_listing() ) {
		return;
	}
	get_template_part( 'template-parts/shop-filter' );
	moc_child_shop_open_state( true );
}

/**
 * Close the results region and the layout.
 *
 * @return void
 */
function moc_child_shop_close() {
	if ( ! moc_child_shop_open_state() ) {
		return;
	}
	echo '</section></div>';
	moc_child_shop_open_state( false );
}

/**
 * No products for the chosen filters: message, "Clear all filters", best sellers.
 *
 * @return void
 */
function moc_child_shop_empty() {
	$orderby = function_exists( 'moc_core_shop_filter_orderby' ) ? moc_core_shop_filter_orderby() : '';
	$clear   = function_exists( 'moc_core_shop_filter_url' ) ? moc_core_shop_filter_url( array(), $orderby ) : wc_get_page_permalink( 'shop' );
	?>
	<div class="empty woocommerce-no-products-found">
		<?php moc_child_the_icon( 'coffee' ); ?>
		<h2><?php esc_html_e( 'No products found', 'moc' ); ?></h2>
		<p><?php esc_html_e( 'No coffees match these filters. Try removing one, or start again from the full shop.', 'moc' ); ?></p>
		<a class="btn btn--secondary" href="<?php echo esc_url( $clear ); ?>"><?php esc_html_e( 'Clear all filters', 'moc' ); ?></a>
	</div>
	<?php if ( shortcode_exists( 'moc_best_sellers' ) ) : ?>
		<h2 class="shop__more"><?php esc_html_e( 'Our best sellers', 'moc' ); ?></h2>
		<?php echo do_shortcode( '[moc_best_sellers limit="3"]' ); ?>
	<?php endif; ?>
	<?php
}

/**
 * Short lead under the Shop title (BE-MOC-15): the Excerpt of the Shop page (Pages › Shop › Excerpt), printed
 * when the Shop page has no content of its own (WooCommerce prints that content instead). Nothing when empty.
 *
 * @return void
 */
function moc_child_shop_lead() {
	if ( ! is_shop() || is_search() || is_paged() ) {
		return;
	}
	$shop_id = wc_get_page_id( 'shop' );
	if ( $shop_id <= 0 || '' !== trim( (string) get_post_field( 'post_content', $shop_id ) ) ) {
		return;
	}
	$lead = trim( wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $shop_id ) ) );
	if ( '' !== $lead ) {
		echo '<p class="lead shop__lead">' . esc_html( $lead ) . '</p>';
	}
}
add_action( 'woocommerce_archive_description', 'moc_child_shop_lead', 20 );

/**
 * Filter script (T13), Grid/List view (CR-01.3) and the selectWoo sort box (CR-01.2): only on product
 * listings, deferred, progressive enhancement.
 *
 * @return void
 */
function moc_child_shop_scripts() {
	if ( ! function_exists( 'moc_core_shop_filter_is_listing' ) || ! moc_core_shop_filter_is_listing() ) {
		return;
	}
	foreach ( array( 'shop-filter', 'shop-view' ) as $file ) {
		wp_enqueue_script(
			'moc-' . $file,
			get_stylesheet_directory_uri() . '/assets/js/' . $file . '.js',
			array(),
			MOC_CHILD_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
	moc_child_enqueue_selects();
}
add_action( 'wp_enqueue_scripts', 'moc_child_shop_scripts', 20 );

/**
 * WooCommerce's own selectWoo (select2 fork, already in WooCommerce – no extra library) for the shop
 * sort box and the product options. Its stylesheet is only needed once the script has run, so it is
 * loaded without blocking the first paint; the native <select> works without JavaScript.
 *
 * @return void
 */
function moc_child_enqueue_selects() {
	if ( ! wp_script_is( 'selectWoo', 'registered' ) ) {
		return;
	}
	wp_enqueue_script(
		'moc-selects',
		get_stylesheet_directory_uri() . '/assets/js/selects.js',
		array( 'jquery', 'selectWoo' ),
		MOC_CHILD_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	if ( wp_style_is( 'select2', 'registered' ) ) {
		wp_enqueue_style( 'select2' );
	}
}

/**
 * Wherever WooCommerce loads selectWoo itself (cart shipping calculator, checkout and My account
 * country/state boxes), also load assets/js/selects.js: its open-list behaviour (opens below, fits the
 * viewport, keyboard ring – same as the moc-fc combobox of moc-core) applies to every selectWoo box.
 * Runs after WooCommerce (priority 10) and the theme's own calls (priority 20).
 *
 * @return void
 */
function moc_child_selectwoo_everywhere() {
	if ( wp_script_is( 'selectWoo', 'enqueued' ) && ! wp_script_is( 'moc-selects', 'enqueued' ) ) {
		moc_child_enqueue_selects();
	}
}
add_action( 'wp_enqueue_scripts', 'moc_child_selectwoo_everywhere', 100 );

/**
 * Load the select2 stylesheet without blocking rendering on the shop and product pages (cart, checkout
 * and account pages keep WooCommerce's normal loading: their country/state boxes are visible at once).
 *
 * @param string $tag    Link tag.
 * @param string $handle Style handle.
 * @return string
 */
function moc_child_async_select2_style( $tag, $handle ) {
	if ( 'select2' !== $handle || is_admin() || ! function_exists( 'is_cart' ) || is_cart() || is_checkout() || is_account_page() ) {
		return $tag;
	}
	return preg_replace( "/media=(['\"])all\\1/", "media='print' onload=\"this.media='all'\"", $tag, 1 ) . '<noscript>' . $tag . '</noscript>';
}
add_filter( 'style_loader_tag', 'moc_child_async_select2_style', 10, 2 );

/**
 * Product pagination (CR-01.7): "Previous" / "Next" with arrows; WooCommerce prints numbers and aria-current.
 *
 * @param array $args paginate_links() arguments.
 * @return array
 */
function moc_child_pagination_args( $args ) {
	$args['prev_text'] = moc_child_icon( 'arrow-right', 'icon--sm icon--flip' ) . '<span class="moc-pg-label">' . esc_html__( 'Previous', 'moc' ) . '</span>';
	$args['next_text'] = '<span class="moc-pg-label">' . esc_html__( 'Next', 'moc' ) . '</span>' . moc_child_icon( 'arrow-right', 'icon--sm' );
	$args['end_size']  = 1;
	$args['mid_size']  = 1;
	return $args;
}
add_filter( 'woocommerce_pagination_args', 'moc_child_pagination_args' );
