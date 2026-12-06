<?php
/**
 * Shop filters – server side (T12, CR-01.5/CR-01.7, LAY-019). Works without JavaScript.
 *
 * Filter parameters (all GET, all optional):
 * - `filter_origin`, `filter_roast`, `filter_brew-method`: WooCommerce's own layered navigation
 *   (comma-separated term slugs, `query_type_<attribute>=or` when several are chosen);
 * - `filter_cat`: product type (product categories: coffee beans, drip bags, gear, gift combos) – only on
 *   the Shop page and in product search; added to the main query here;
 * - `min_price`, `max_price`: WooCommerce's price filter (product lookup table, a product matches when its
 *   price range overlaps the chosen range – same rule as WC_Query::price_filter_post_clauses());
 * - `filter_stock=instock`: "In stock only", added to the main query here;
 * - `orderby=price|price-desc`.
 * This file:
 * - defines the groups and reads the chosen values from $_GET, type-checked first (strings or arrays of
 *   strings only, RV-201) and whitelisted against existing terms / numbers;
 * - builds canonical filter URLs (used by the form, the "remove filter" chips and the JS);
 * - turns the plain HTML form submission (`filter_origin[]=a&filter_origin[]=b`, empty price boxes) into
 *   the canonical URL with one redirect;
 * - counts the products per filter value in the current context (Shop, category archive or product
 *   search) combined with the other active filters (faceted counts, LAY-019).
 * Markup lives in the theme (moc-child/template-parts/shop-filter.php).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checkbox filter groups: GET key suffix => taxonomy and visible label. `cat` (product type) is not a
 * WooCommerce attribute; it is applied by moc_core_shop_filter_query().
 *
 * @return array<string, array{taxonomy: string, label: string}>
 */
function moc_core_shop_filter_groups() {
	$groups = array(
		'cat'         => array(
			'taxonomy' => 'product_cat',
			'label'    => __( 'Product type', 'moc' ),
		),
		'origin'      => array(
			'taxonomy' => 'pa_origin',
			'label'    => __( 'Origin', 'moc' ),
		),
		'roast'       => array(
			'taxonomy' => 'pa_roast',
			'label'    => __( 'Roast', 'moc' ),
		),
		'brew-method' => array(
			'taxonomy' => 'pa_brew-method',
			'label'    => __( 'Brew method', 'moc' ),
		),
	);
	// Attribute groups are named like the attribute (Products › Attributes › Name), as on the product page
	// (BE-MOC-09); the label above is only the fallback when WooCommerce is not loaded.
	if ( function_exists( 'wc_attribute_label' ) ) {
		foreach ( $groups as $key => $group ) {
			if ( 0 === strpos( $group['taxonomy'], 'pa_' ) ) {
				$label = (string) wc_attribute_label( $group['taxonomy'] );
				if ( '' !== trim( $label ) && $label !== $group['taxonomy'] ) {
					$groups[ $key ]['label'] = $label;
				}
			}
		}
	}
	// A category archive is already one product type.
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		unset( $groups['cat'] );
	}
	return $groups;
}

/**
 * Sort options offered by the shop (value => label). '' = the shop's default order.
 *
 * @return array<string, string>
 */
function moc_core_shop_sort_options() {
	return array(
		''           => __( 'Featured', 'moc' ),
		'price'      => __( 'Price: low to high', 'moc' ),
		'price-desc' => __( 'Price: high to low', 'moc' ),
	);
}

/**
 * Terms of a group that have published products, in the attribute's order (cached per request).
 *
 * @param string $key Group key, e.g. "roast".
 * @return WP_Term[] Keyed by slug.
 */
function moc_core_shop_filter_terms( $key ) {
	static $cache = array();
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$groups        = moc_core_shop_filter_groups();
	$cache[ $key ] = array();
	if ( ! isset( $groups[ $key ] ) || ! taxonomy_exists( $groups[ $key ]['taxonomy'] ) ) {
		return $cache[ $key ];
	}
	$args  = array(
		'taxonomy'   => $groups[ $key ]['taxonomy'],
		'hide_empty' => true,
		'orderby'    => 'menu_order',
	);
	$terms = get_terms( $args );
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$cache[ $key ][ $term->slug ] = $term;
	}
	return $cache[ $key ];
}

/**
 * Read one raw GET value as a list of strings. Anything else (nested arrays, objects) is dropped.
 *
 * @param string $name GET parameter name.
 * @return string[]
 */
function moc_core_shop_filter_get_list( $name ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET filters, no state change.
	if ( ! isset( $_GET[ $name ] ) ) {
		return array();
	}
	$raw = wp_unslash( $_GET[ $name ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- type-checked and sanitized below.
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( is_string( $raw ) ) {
		$raw = explode( ',', $raw );
	}
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$out = array();
	foreach ( $raw as $item ) {
		if ( is_string( $item ) && '' !== $item ) {
			$out[] = sanitize_title( $item );
		}
	}
	return $out;
}

/**
 * Chosen terms per group, whitelisted against existing terms.
 *
 * @return array<string, string[]> Group key => term slugs (only groups with a choice).
 */
function moc_core_shop_filter_chosen() {
	$chosen = array();
	foreach ( array_keys( moc_core_shop_filter_groups() ) as $key ) {
		$valid = moc_core_shop_filter_terms( $key );
		$slugs = array_values( array_unique( array_intersect( moc_core_shop_filter_get_list( 'filter_' . $key ), array_keys( $valid ) ) ) );
		if ( $slugs ) {
			$chosen[ $key ] = $slugs;
		}
	}
	return $chosen;
}

/**
 * One price bound from $_GET: a non-negative number as a short string ("15", "15.5"), or '' when missing,
 * empty or not a plain string number (RV-201).
 *
 * @param string $name min_price|max_price.
 * @return string
 */
function moc_core_shop_filter_price_arg( $name ) {
	$raw = isset( $_GET[ $name ] ) ? wp_unslash( $_GET[ $name ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only GET; type-checked and validated below.
	if ( ! is_string( $raw ) ) {
		return '';
	}
	$raw = trim( $raw );
	if ( '' === $raw || ! is_numeric( $raw ) || (float) $raw < 0 || (float) $raw > 100000 ) {
		return '';
	}
	return moc_core_shop_filter_number( (float) $raw );
}

/**
 * Short number string: 15 → "15", 15.5 → "15.5".
 *
 * @param float $value Number.
 * @return string
 */
function moc_core_shop_filter_number( $value ) {
	return rtrim( rtrim( number_format( (float) $value, 2, '.', '' ), '0' ), '.' );
}

/**
 * Price range, stock and checkbox choices of the current request (cached).
 *
 * @return array{terms: array<string, string[]>, min: string, max: string, stock: bool}
 */
function moc_core_shop_filter_state() {
	static $state = null;
	if ( null !== $state ) {
		return $state;
	}
	$min = moc_core_shop_filter_price_arg( 'min_price' );
	$max = moc_core_shop_filter_price_arg( 'max_price' );
	if ( '' !== $min && '' !== $max && (float) $min > (float) $max ) {
		list( $min, $max ) = array( $max, $min );
	}
	$stock = moc_core_shop_filter_get_list( 'filter_stock' );
	$state = array(
		'terms' => moc_core_shop_filter_chosen(),
		'min'   => $min,
		'max'   => $max,
		'stock' => in_array( 'instock', $stock, true ),
	);
	return $state;
}

/**
 * Number of active filter values (checkboxes + price range + stock), for the "Filters (n)" label.
 *
 * @param array|null $state State (default: current request).
 * @return int
 */
function moc_core_shop_filter_active_count( $state = null ) {
	$state = null === $state ? moc_core_shop_filter_state() : $state;
	return array_sum( array_map( 'count', $state['terms'] ) ) + ( ( '' !== $state['min'] || '' !== $state['max'] ) ? 1 : 0 ) + ( $state['stock'] ? 1 : 0 );
}

/**
 * Current sort value if it is one of the offered options, else ''.
 *
 * @return string
 */
function moc_core_shop_filter_orderby() {
	$raw = isset( $_GET['orderby'] ) ? wp_unslash( $_GET['orderby'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only GET; type-checked and whitelisted below.
	if ( ! is_string( $raw ) ) {
		return '';
	}
	$value = sanitize_key( $raw );
	return ( '' !== $value && array_key_exists( $value, moc_core_shop_sort_options() ) ) ? $value : '';
}

/**
 * Search term kept when filtering product search results ('' when not a product search).
 *
 * @return string
 */
function moc_core_shop_filter_search() {
	return ( is_search() && 'product' === get_query_var( 'post_type' ) ) ? get_search_query( false ) : '';
}

/**
 * Base URL of the current product listing (Shop, category/tag archive, or product search), page 1.
 *
 * @return string
 */
function moc_core_shop_filter_base_url() {
	$search = moc_core_shop_filter_search();
	if ( '' !== $search ) {
		return add_query_arg(
			array(
				's'         => rawurlencode( $search ),
				'post_type' => 'product',
			),
			home_url( '/' )
		);
	}
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$link = get_term_link( get_queried_object() );
		if ( is_string( $link ) ) {
			return $link;
		}
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

/**
 * Canonical listing URL for a filter state (page 1).
 *
 * @param array<string, string[]> $chosen  Group key => term slugs (already whitelisted).
 * @param string                  $orderby Sort value ('' = default).
 * @param array                   $extra   Optional price range and stock: min, max (number strings), stock (bool).
 * @return string
 */
function moc_core_shop_filter_url( $chosen, $orderby = '', $extra = array() ) {
	$args = array();
	foreach ( array_keys( moc_core_shop_filter_groups() ) as $key ) {
		if ( empty( $chosen[ $key ] ) ) {
			continue;
		}
		$args[ 'filter_' . $key ] = implode( ',', array_map( 'sanitize_title', $chosen[ $key ] ) );
		if ( count( $chosen[ $key ] ) > 1 && 'cat' !== $key ) {
			$args[ 'query_type_' . $key ] = 'or';
		}
	}
	if ( isset( $extra['min'] ) && '' !== $extra['min'] ) {
		$args['min_price'] = moc_core_shop_filter_number( (float) $extra['min'] );
	}
	if ( isset( $extra['max'] ) && '' !== $extra['max'] ) {
		$args['max_price'] = moc_core_shop_filter_number( (float) $extra['max'] );
	}
	if ( ! empty( $extra['stock'] ) ) {
		$args['filter_stock'] = 'instock';
	}
	if ( '' !== $orderby ) {
		$args['orderby'] = $orderby;
	}
	return add_query_arg( $args, moc_core_shop_filter_base_url() );
}

/**
 * Canonical URL of a full state array (moc_core_shop_filter_state() shape).
 *
 * @param array  $state   State.
 * @param string $orderby Sort value.
 * @return string
 */
function moc_core_shop_filter_state_url( $state, $orderby = '' ) {
	return moc_core_shop_filter_url( $state['terms'], $orderby, $state );
}

/**
 * Is the current request a product listing that shows the filters?
 *
 * @return bool
 */
function moc_core_shop_filter_is_listing() {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || '' !== moc_core_shop_filter_search() );
}

/**
 * No-JS form submission sends arrays (filter_roast[]=light&filter_roast[]=dark), empty price boxes
 * (min_price=&max_price=, which WooCommerce would read as a maximum of $0) and an empty sort value.
 * Redirect such requests once to the canonical URL. Arrays without a single valid term are left alone
 * (WooCommerce ignores them; the page renders normally).
 *
 * @return void
 */
function moc_core_shop_filter_redirect() {
	if ( ! moc_core_shop_filter_is_listing() ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET, only the type/emptiness is checked here.
	$messy = false;
	foreach ( array_keys( moc_core_shop_filter_groups() ) as $key ) {
		if ( isset( $_GET[ 'filter_' . $key ] ) && is_array( $_GET[ 'filter_' . $key ] ) ) {
			$messy = true;
		}
	}
	foreach ( array( 'min_price', 'max_price', 'orderby', 'filter_stock' ) as $name ) {
		if ( isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) && '' === trim( wp_unslash( $_GET[ $name ] ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with ''.
			$messy = true;
		}
	}
	foreach ( array( 'min_price', 'max_price' ) as $name ) {
		if ( isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) && '' !== trim( wp_unslash( $_GET[ $name ] ) ) && '' === moc_core_shop_filter_price_arg( $name ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by moc_core_shop_filter_price_arg().
			$messy = true; // Not a number: drop it instead of letting WooCommerce read it as 0.
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( ! $messy ) {
		return;
	}
	$state = moc_core_shop_filter_state();
	wp_safe_redirect( moc_core_shop_filter_state_url( $state, moc_core_shop_filter_orderby() ), 302 );
	exit;
}
add_action( 'template_redirect', 'moc_core_shop_filter_redirect', 5 );

/**
 * Several terms in one group widen the result (Light OR Medium); groups still combine with AND.
 *
 * @return string
 */
function moc_core_shop_filter_query_type() {
	return 'or';
}
add_filter( 'woocommerce_layered_nav_default_query_type', 'moc_core_shop_filter_query_type' );

/**
 * A product search that leaves one result normally jumps to that product. With filters applied the visitor
 * is narrowing a list (often by AJAX), so stay on the results page.
 *
 * @param bool $redirect Whether WooCommerce redirects.
 * @return bool
 */
function moc_core_shop_filter_single_result( $redirect ) {
	return moc_core_shop_filter_active_count() > 0 ? false : $redirect;
}
add_filter( 'woocommerce_redirect_single_search_result', 'moc_core_shop_filter_single_result' );

/**
 * Product type and stock filters on the main product query (WooCommerce handles the attributes and the
 * price range itself).
 *
 * @param WP_Query $q Main product query.
 * @return void
 */
function moc_core_shop_filter_query( $q ) {
	if ( ! $q instanceof WP_Query || ! $q->is_main_query() ) {
		return;
	}
	$state = moc_core_shop_filter_state();
	if ( ! empty( $state['terms']['cat'] ) ) {
		$tax   = (array) $q->get( 'tax_query' );
		$tax[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $state['terms']['cat'],
			'operator' => 'IN',
		);
		$q->set( 'tax_query', $tax );
	}
	if ( $state['stock'] ) {
		$meta   = (array) $q->get( 'meta_query' );
		$meta[] = array(
			'key'   => '_stock_status',
			'value' => 'instock',
		);
		$q->set( 'meta_query', $meta );
	}
}
add_action( 'woocommerce_product_query', 'moc_core_shop_filter_query' );

/**
 * Products of the current context (Shop / category archive / product search, no filters applied) with
 * their terms per group, price range and stock status – one query each, cached per request.
 *
 * @return array{ids: int[], terms: array<string, array<int, string[]>>, price: array<int, float[]>, stock: array<int, string>}
 */
function moc_core_shop_filter_matrix() {
	static $matrix = null;
	if ( null !== $matrix ) {
		return $matrix;
	}
	global $wpdb;

	$args   = array(
		'post_type'              => 'product',
		'post_status'            => 'publish',
		'fields'                 => 'ids',
		'posts_per_page'         => -1,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'tax_query'              => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small catalogue, one query per page view.
	);
	$hidden = function_exists( 'wc_get_product_visibility_term_ids' ) ? wc_get_product_visibility_term_ids() : array();
	$search = moc_core_shop_filter_search();
	$skip   = '' !== $search ? 'exclude-from-search' : 'exclude-from-catalog';
	if ( ! empty( $hidden[ $skip ] ) ) {
		$args['tax_query'][] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => array( (int) $hidden[ $skip ] ),
			'operator' => 'NOT IN',
		);
	}
	if ( '' !== $search ) {
		$args['s'] = $search;
	} elseif ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$args['tax_query'][] = array(
				'taxonomy' => $term->taxonomy,
				'field'    => 'term_id',
				'terms'    => array( (int) $term->term_id ),
			);
		}
	}
	$ids    = array_map( 'intval', get_posts( $args ) );
	$matrix = array(
		'ids'   => $ids,
		'terms' => array(),
		'price' => array(),
		'stock' => array(),
	);
	if ( ! $ids ) {
		return $matrix;
	}

	foreach ( moc_core_shop_filter_groups() as $key => $group ) {
		$matrix['terms'][ $key ] = array();
		$rows                    = wp_get_object_terms( $ids, $group['taxonomy'], array( 'fields' => 'all_with_object_id' ) );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$matrix['terms'][ $key ][ (int) $row->object_id ][] = $row->slug;
		}
	}

	if ( isset( $wpdb->wc_product_meta_lookup ) ) {
		// SEC-MOC-04: one %d placeholder per ID, values bound by prepare() (the IDs are integers already).
		$place = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read-only lookup table of WooCommerce, cached per request by the caller.
			$wpdb->prepare(
				"SELECT product_id, min_price, max_price, stock_status FROM {$wpdb->wc_product_meta_lookup} WHERE product_id IN ({$place})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table name from $wpdb; $place holds only %d placeholders.
				$ids
			)
		);
		foreach ( (array) $rows as $row ) {
			$matrix['price'][ (int) $row->product_id ] = array( (float) $row->min_price, (float) $row->max_price );
			$matrix['stock'][ (int) $row->product_id ] = (string) $row->stock_status;
		}
	}
	return $matrix;
}

/**
 * Does a product of the context match the state? One group can be left out (for its own counts).
 *
 * @param int    $id    Product ID.
 * @param array  $state Filter state.
 * @param string $skip  Group key to ignore ('' = none).
 * @return bool
 */
function moc_core_shop_filter_matches( $id, $state, $skip = '' ) {
	$matrix = moc_core_shop_filter_matrix();
	foreach ( $state['terms'] as $key => $slugs ) {
		if ( $key === $skip ) {
			continue;
		}
		$have = isset( $matrix['terms'][ $key ][ $id ] ) ? $matrix['terms'][ $key ][ $id ] : array();
		if ( ! array_intersect( $slugs, $have ) ) {
			return false;
		}
	}
	if ( 'stock' !== $skip && $state['stock'] && ( isset( $matrix['stock'][ $id ] ) ? $matrix['stock'][ $id ] : '' ) !== 'instock' ) {
		return false;
	}
	if ( 'price' !== $skip && ( '' !== $state['min'] || '' !== $state['max'] ) ) {
		if ( ! isset( $matrix['price'][ $id ] ) ) {
			return false;
		}
		$min = '' !== $state['min'] ? (float) $state['min'] : 0.0;
		$max = '' !== $state['max'] ? (float) $state['max'] : PHP_INT_MAX;
		// WooCommerce: NOT ( max < product min OR min > product max ) – the ranges overlap.
		if ( $max < $matrix['price'][ $id ][0] || $min > $matrix['price'][ $id ][1] ) {
			return false;
		}
	}
	return true;
}

/**
 * Product counts per value of a group in the current context, with the other active filters applied.
 *
 * @param string $key Group key, or "stock".
 * @return array<string, int> Slug (or "instock") => count.
 */
function moc_core_shop_filter_counts( $key ) {
	static $cache = array();
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$matrix = moc_core_shop_filter_matrix();
	$state  = moc_core_shop_filter_state();
	$counts = array();
	foreach ( $matrix['ids'] as $id ) {
		if ( ! moc_core_shop_filter_matches( $id, $state, $key ) ) {
			continue;
		}
		if ( 'stock' === $key ) {
			if ( 'instock' === ( isset( $matrix['stock'][ $id ] ) ? $matrix['stock'][ $id ] : '' ) ) {
				$counts['instock'] = ( isset( $counts['instock'] ) ? $counts['instock'] : 0 ) + 1;
			}
			continue;
		}
		foreach ( isset( $matrix['terms'][ $key ][ $id ] ) ? array_unique( $matrix['terms'][ $key ][ $id ] ) : array() as $slug ) {
			$counts[ $slug ] = ( isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0 ) + 1;
		}
	}
	$cache[ $key ] = $counts;
	return $counts;
}

/**
 * Terms of a group that exist in the current context (no filters applied), so a category archive or a
 * search does not list values with no product at all. Keyed by slug, in the attribute's order.
 *
 * @param string $key Group key.
 * @return WP_Term[]
 */
function moc_core_shop_filter_context_terms( $key ) {
	$matrix  = moc_core_shop_filter_matrix();
	$present = array();
	foreach ( isset( $matrix['terms'][ $key ] ) ? $matrix['terms'][ $key ] : array() as $slugs ) {
		foreach ( $slugs as $slug ) {
			$present[ $slug ] = true;
		}
	}
	$chosen = moc_core_shop_filter_state()['terms'];
	$out    = array();
	foreach ( moc_core_shop_filter_terms( $key ) as $slug => $term ) {
		if ( isset( $present[ $slug ] ) || in_array( $slug, isset( $chosen[ $key ] ) ? $chosen[ $key ] : array(), true ) ) {
			$out[ $slug ] = $term;
		}
	}
	return $out;
}

/**
 * Lowest and highest price in the current context (for the price boxes' placeholders and limits).
 *
 * @return array{0: float, 1: float}|array{} Empty when unknown.
 */
function moc_core_shop_filter_price_bounds() {
	$matrix = moc_core_shop_filter_matrix();
	if ( ! $matrix['price'] ) {
		return array();
	}
	$mins = wp_list_pluck( $matrix['price'], 0 );
	$maxs = wp_list_pluck( $matrix['price'], 1 );
	return array( (float) floor( min( $mins ) ), (float) ceil( max( $maxs ) ) );
}

/**
 * Guard WooCommerce's own listing parameters against array input (RV-201).
 *
 * WooCommerce 11.3.1 reads `orderby` and `rating_filter` from $_GET as strings while building
 * the main product query: `?rating_filter[]=1` throws a TypeError (HTTP 500) and
 * `?orderby[x][]=1` logs a PHP warning; `min_price[]`/`max_price[]` would be read as 1. Such URLs are
 * never produced by this site, so on a front-end GET request they are redirected once to the same URL
 * without the malformed parameters – before the main query runs. WooCommerce itself is not modified.
 *
 * @return void
 */
function moc_core_strip_malformed_query_args() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	if ( 'GET' !== $method && 'HEAD' !== $method ) {
		return;
	}
	$bad = array();
	foreach ( (array) apply_filters( 'moc_core_string_only_query_args', array( 'orderby', 'order', 'rating_filter', 'min_price', 'max_price', 'filter_stock', 'view' ) ) as $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- type check only, no state change.
		if ( is_string( $name ) && isset( $_GET[ $name ] ) && ! is_string( $_GET[ $name ] ) ) {
			$bad[] = $name;
		}
	}
	if ( ! $bad ) {
		return;
	}
	wp_safe_redirect( remove_query_arg( $bad ), 302 );
	exit;
}
add_action( 'init', 'moc_core_strip_malformed_query_args', 0 );
