<?php
/**
 * Mộc Roastery – product seed (PHP part, run by seed/seed.sh with `wp eval-file`).
 *
 * Usage: wp eval-file seed-products.php <path to products.json> <step> [type]
 *   step "taxonomies": global attributes (pa_*) with their terms + product categories (T04).
 *   step "products":   the products of products.json (T05 variable coffees, T06 drip bags, gear, combo);
 *                      optional [type] (variable|simple|grouped) limits the run to one product type.
 *
 * Values from Site settings in descriptions are written {{token:handling_time}} (see moc_seed_tokens() in
 * lib.php): saved as tokens, so the classic editor shows the value and the front end follows Settings.
 *
 * Idempotent: attributes are matched by slug, terms and categories by slug, products and variations by
 * meta `moc_seed_key` (then SKU). Existing items are saved only when a value differs. Nothing is deleted.
 * Images must be imported first (seed-media.php).
 *
 * @package Moc_Roastery_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/lib.php';

if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce is not active – run seed/setup.sh first.' );
}

// $args holds the extra arguments given to `wp eval-file`.
$moc_seed_args = isset( $args ) && is_array( $args ) ? $args : array();
$moc_seed_file = isset( $moc_seed_args[0] ) ? (string) $moc_seed_args[0] : '';
$moc_seed_step = isset( $moc_seed_args[1] ) ? (string) $moc_seed_args[1] : 'taxonomies';
$moc_seed_type = isset( $moc_seed_args[2] ) ? (string) $moc_seed_args[2] : '';
$moc_seed_data = moc_seed_json( $moc_seed_file );

/**
 * Create or update a global product attribute and make its taxonomy usable in this request.
 *
 * @param array $def Attribute definition: slug, name, order_by.
 * @return string Taxonomy name, e.g. pa_roast.
 */
function moc_seed_attribute( array $def ) {
	$slug     = sanitize_title( $def['slug'] );
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	$wanted   = array(
		'name'         => $def['name'],
		'slug'         => $slug,
		'type'         => 'select',
		'order_by'     => isset( $def['order_by'] ) ? $def['order_by'] : 'menu_order',
		'has_archives' => true,
	);
	$id       = wc_attribute_taxonomy_id_by_name( $slug );

	if ( ! $id ) {
		$id = wc_create_attribute( $wanted );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( sprintf( 'Attribute %s: %s', $slug, $id->get_error_message() ) );
		}
		WP_CLI::log( sprintf( '• attribute %s created (#%d)', $taxonomy, $id ) );
	} else {
		$current = wc_get_attribute( $id );
		if ( $current->name !== $wanted['name'] || $current->type !== $wanted['type'] || $current->order_by !== $wanted['order_by'] || ! $current->has_archives ) {
			$res = wc_update_attribute( $id, $wanted );
			if ( is_wp_error( $res ) ) {
				WP_CLI::error( sprintf( 'Attribute %s: %s', $slug, $res->get_error_message() ) );
			}
			WP_CLI::log( sprintf( '• attribute %s updated', $taxonomy ) );
		}
	}

	// A new attribute's taxonomy is only registered by WooCommerce on the next request.
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy(
			$taxonomy,
			array( 'product' ),
			array(
				'hierarchical' => false,
				'label'        => $def['name'],
				'query_var'    => true,
			)
		);
	}
	return $taxonomy;
}

/**
 * Create or update a term by slug; keeps the JSON order in term meta `order` (used by menu_order sorting).
 *
 * @param string $taxonomy    Taxonomy.
 * @param string $slug        Term slug.
 * @param string $name        Term name.
 * @param string $description Term description.
 * @param int    $order       Position (0-based) or -1 to leave the order alone.
 * @return int Term id.
 */
function moc_seed_term( $taxonomy, $slug, $name, $description = '', $order = -1 ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( ! $term ) {
		$res = wp_insert_term(
			$name,
			$taxonomy,
			array(
				'slug'        => $slug,
				'description' => $description,
			)
		);
		if ( is_wp_error( $res ) ) {
			WP_CLI::error( sprintf( 'Term %s/%s: %s', $taxonomy, $slug, $res->get_error_message() ) );
		}
		$term_id = (int) $res['term_id'];
		WP_CLI::log( sprintf( '• %s "%s" created (#%d)', $taxonomy, $name, $term_id ) );
	} else {
		$term_id = (int) $term->term_id;
		if ( $term->name !== $name || ( '' !== $description && ! moc_seed_same_tokens( $term->description, $description ) ) ) {
			wp_update_term(
				$term_id,
				$taxonomy,
				array(
					'name'        => $name,
					'description' => '' !== $description ? $description : $term->description,
				)
			);
			WP_CLI::log( sprintf( '• %s "%s" updated', $taxonomy, $name ) );
		}
	}
	if ( $order >= 0 && (string) get_term_meta( $term_id, 'order', true ) !== (string) $order ) {
		update_term_meta( $term_id, 'order', $order );
	}
	return $term_id;
}

/**
 * Product categories. WooCommerce's default "Uncategorized" category cannot be deleted, so it is
 * renamed to the first category of the seed (Coffee Beans) instead – nothing is removed.
 *
 * @param array $categories Category definitions: slug, name, description.
 * @return void
 */
function moc_seed_categories( array $categories ) {
	foreach ( $categories as $i => $cat ) {
		$categories[ $i ]['description'] = moc_seed_tokens( (string) $cat['description'] );
	}
	$default_id = (int) get_option( 'default_product_cat' );
	$default    = $default_id ? get_term( $default_id, 'product_cat' ) : null;
	$first      = reset( $categories );
	if ( $default instanceof WP_Term && 'uncategorized' === $default->slug && $first && ! get_term_by( 'slug', $first['slug'], 'product_cat' ) ) {
		wp_update_term(
			$default_id,
			'product_cat',
			array(
				'name'        => $first['name'],
				'slug'        => $first['slug'],
				'description' => $first['description'],
			)
		);
		WP_CLI::log( sprintf( '• default category "Uncategorized" (#%d) renamed to "%s"', $default_id, $first['name'] ) );
	}
	foreach ( array_values( $categories ) as $i => $cat ) {
		moc_seed_term( 'product_cat', $cat['slug'], $cat['name'], $cat['description'], $i );
	}
}

/**
 * Normalise a value for comparison (WooCommerce getters return strings, ints or bools).
 *
 * @param mixed  $value Value.
 * @param string $cast  '' | 'int' | 'ints' (list of ints, order kept) | 'assoc' (string map, key order ignored).
 * @return string
 */
function moc_seed_norm( $value, $cast = '' ) {
	if ( 'int' === $cast ) {
		return (string) (int) $value;
	}
	if ( 'ints' === $cast ) {
		return implode( ',', array_map( 'intval', (array) $value ) );
	}
	if ( 'assoc' === $cast ) {
		$value = array_map( 'strval', (array) $value );
		ksort( $value );
		return (string) wp_json_encode( $value );
	}
	if ( is_bool( $value ) ) {
		return $value ? '1' : '0';
	}
	return (string) $value;
}

/**
 * Set a WooCommerce object property only when it differs (so an unchanged object is not saved).
 *
 * @param WC_Data $obj   Product or variation.
 * @param string  $prop  Property, e.g. "regular_price".
 * @param mixed   $value Wanted value.
 * @param string  $cast  See moc_seed_norm().
 * @return void
 */
function moc_seed_prop( $obj, $prop, $value, $cast = '' ) {
	$current = $obj->{"get_$prop"}( 'edit' );
	if ( moc_seed_norm( $current, $cast ) !== moc_seed_norm( $value, $cast ) ) {
		$obj->{"set_$prop"}( $value );
	}
}

/**
 * Comparable signature of a product's attribute list.
 *
 * @param WC_Product_Attribute[] $attributes Attributes.
 * @return string
 */
function moc_seed_attr_signature( array $attributes ) {
	$sig = array();
	foreach ( $attributes as $attr ) {
		$options = $attr->get_options();
		if ( $attr->is_taxonomy() ) {
			$options = array_map( 'intval', $options );
			sort( $options );
		}
		$sig[] = implode(
			'|',
			array( $attr->get_name(), (int) $attr->get_id(), implode( ',', $options ), (int) $attr->get_visible(), (int) $attr->get_variation(), (int) $attr->get_position() )
		);
	}
	return implode( ';', $sig );
}

/**
 * Build the wanted attribute list of a product: Weight + Grind (custom, used for variations) for
 * variable products, then the global attributes (Origin, Roast, Flavor notes, Brew method) it has terms for.
 *
 * @param array $def  Product definition.
 * @param array $data Whole products.json.
 * @return WC_Product_Attribute[]
 */
function moc_seed_build_attributes( array $def, array $data ) {
	$list     = array();
	$position = 0;
	if ( 'variable' === $def['type'] ) {
		foreach ( $data['variation_attributes'] as $var_attr ) {
			$attr = new WC_Product_Attribute();
			$attr->set_id( 0 );
			$attr->set_name( $var_attr['name'] );
			$attr->set_options( $var_attr['options'] );
			$attr->set_visible( true );
			$attr->set_variation( true );
			$attr->set_position( $position++ );
			$list[] = $attr;
		}
	}
	foreach ( $data['attributes'] as $global ) {
		if ( empty( $def[ $global['slug'] ] ) ) {
			continue;
		}
		$taxonomy = wc_attribute_taxonomy_name( $global['slug'] );
		$term_ids = array();
		foreach ( $def[ $global['slug'] ] as $term_slug ) {
			$term = get_term_by( 'slug', $term_slug, $taxonomy );
			if ( ! $term ) {
				WP_CLI::error( sprintf( '%s: term %s/%s not found – run the taxonomies step first.', $def['key'], $taxonomy, $term_slug ) );
			}
			$term_ids[] = (int) $term->term_id;
		}
		$attr = new WC_Product_Attribute();
		$attr->set_id( wc_attribute_taxonomy_id_by_name( $global['slug'] ) );
		$attr->set_name( $taxonomy );
		$attr->set_options( $term_ids );
		$attr->set_visible( true );
		$attr->set_variation( false );
		$attr->set_position( $position++ );
		$list[] = $attr;
	}
	return $list;
}

/**
 * Sync post-level fields WooCommerce's CRUD does not cover (author) and seed/brew meta.
 *
 * @param int   $post_id Product ID.
 * @param array $meta    Meta key => value.
 * @param int   $author  Author user ID.
 * @return bool Whether anything changed.
 */
function moc_seed_post_extras( $post_id, array $meta, $author ) {
	$changed = false;
	if ( (int) get_post_field( 'post_author', $post_id ) !== $author ) {
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_author' => $author,
			)
		);
		$changed = true;
	}
	foreach ( $meta as $key => $value ) {
		if ( (string) get_post_meta( $post_id, $key, true ) !== (string) $value ) {
			update_post_meta( $post_id, $key, $value );
			$changed = true;
		}
	}
	return $changed;
}

/**
 * Create or update the 9 variations (Weight × Grind) of a variable product.
 *
 * @param WC_Product_Variable $product Parent product (saved).
 * @param array               $def     Product definition.
 * @param array               $data    Whole products.json.
 * @return array{created:int,updated:int,unchanged:int}
 */
function moc_seed_variations( $product, array $def, array $data ) {
	$weights = $data['variation_attributes']['weight'];
	$grinds  = $data['variation_attributes']['grind'];
	$wkey    = sanitize_title( $weights['name'] );
	$gkey    = sanitize_title( $grinds['name'] );
	$out_of  = array();
	foreach ( isset( $def['out_of_stock_variations'] ) ? $def['out_of_stock_variations'] : array() as $pair ) {
		$out_of[] = $pair[0] . '|' . $pair[1];
	}
	$tally = array(
		'created'   => 0,
		'updated'   => 0,
		'unchanged' => 0,
	);
	$order = 0;

	foreach ( $weights['options'] as $wi => $weight ) {
		foreach ( $grinds['options'] as $gi => $grind ) {
			$suffix = $weights['sku'][ $wi ] . '-' . $grinds['sku'][ $gi ];
			$key    = $def['key'] . '-' . $suffix;
			$sku    = $def['sku'] . '-' . $suffix;
			$id     = moc_seed_find( $key, 'product_variation' );
			if ( ! $id ) {
				$id = (int) wc_get_product_id_by_sku( $sku );
			}
			$variation = $id ? wc_get_product( $id ) : new WC_Product_Variation();
			if ( ! $variation instanceof WC_Product_Variation ) {
				WP_CLI::error( sprintf( '%s: #%d is not a variation.', $key, $id ) );
			}
			$is_new = ! $variation->get_id();

			moc_seed_prop( $variation, 'parent_id', $product->get_id(), 'int' );
			moc_seed_prop(
				$variation,
				'attributes',
				array(
					$wkey => $weight,
					$gkey => $grind,
				),
				'assoc'
			);
			moc_seed_prop( $variation, 'sku', $sku );
			moc_seed_prop( $variation, 'status', 'publish' );
			moc_seed_prop( $variation, 'menu_order', $order++, 'int' );
			moc_seed_prop( $variation, 'regular_price', $def['prices'][ $weight ] );
			moc_seed_prop( $variation, 'sale_price', '' );
			moc_seed_prop( $variation, 'manage_stock', false );
			moc_seed_prop( $variation, 'stock_status', in_array( $weight . '|' . $grind, $out_of, true ) ? 'outofstock' : 'instock' );
			$image = isset( $def['weight_images'][ $weight ] ) ? moc_seed_image_id( $def['weight_images'][ $weight ] ) : 0;
			moc_seed_prop( $variation, 'image_id', $image, 'int' );

			$changed = $is_new || (bool) $variation->get_changes();
			if ( $changed ) {
				$variation->save();
			}
			if ( (string) get_post_meta( $variation->get_id(), 'moc_seed_key', true ) !== $key ) {
				update_post_meta( $variation->get_id(), 'moc_seed_key', $key );
				$changed = true;
			}
			++$tally[ $is_new ? 'created' : ( $changed ? 'updated' : 'unchanged' ) ];
		}
	}
	return $tally;
}

/**
 * Create or update one product from its definition.
 *
 * @param array $def        Product definition.
 * @param array $data       Whole products.json.
 * @param int   $author     Author user ID.
 * @param int   $menu_order Position in the shop's default sorting.
 * @return void
 */
function moc_seed_product( array $def, array $data, $author, $menu_order ) {
	$classes = array(
		'variable' => 'WC_Product_Variable',
		'simple'   => 'WC_Product_Simple',
		'grouped'  => 'WC_Product_Grouped',
	);
	if ( ! isset( $classes[ $def['type'] ] ) ) {
		WP_CLI::error( sprintf( '%s: unknown product type %s.', $def['key'], $def['type'] ) );
	}

	$id = moc_seed_find( $def['key'], 'product' );
	if ( ! $id ) {
		$id = (int) wc_get_product_id_by_sku( $def['sku'] );
	}
	$product = $id ? wc_get_product( $id ) : new $classes[ $def['type'] ]();
	// CR-01.8: a product may change type in place (same ID, nothing deleted) when products.json allows it,
	// e.g. the Gift Combo grouped → simple. The former children stay separate products.
	$convert_from = isset( $def['convert_from'] ) ? (array) $def['convert_from'] : array();
	if ( $product && ! is_a( $product, $classes[ $def['type'] ] ) && in_array( $product->get_type(), $convert_from, true ) ) {
		WP_CLI::log( sprintf( '• product %s: type %s → %s (same ID #%d)', $def['sku'], $product->get_type(), $def['type'], $id ) );
		$product = new $classes[ $def['type'] ]( $id );
	}
	if ( ! $product || ! is_a( $product, $classes[ $def['type'] ] ) ) {
		WP_CLI::error( sprintf( '%s: existing product #%d is not of type %s – not touched.', $def['key'], $id, $def['type'] ) );
	}
	$is_new = ! $product->get_id();

	$category = get_term_by( 'slug', $def['category'], 'product_cat' );
	if ( ! $category ) {
		WP_CLI::error( sprintf( '%s: category %s not found – run the taxonomies step first.', $def['key'], $def['category'] ) );
	}
	$gallery = array();
	foreach ( isset( $def['gallery'] ) ? $def['gallery'] : array() as $image ) {
		$gallery[] = moc_seed_image_id( $image );
	}

	moc_seed_prop( $product, 'name', $def['name'] );
	moc_seed_prop( $product, 'slug', $def['slug'] );
	moc_seed_prop( $product, 'status', 'publish' );
	moc_seed_prop( $product, 'sku', $def['sku'] );
	// Values from Site settings ({{token:handling_time}}) become tokens: the classic editor shows the value.
	foreach ( array( 'description', 'short_description' ) as $text_prop ) {
		$wanted = moc_seed_tokens( (string) $def[ $text_prop ] );
		if ( ! moc_seed_same_tokens( $product->{"get_$text_prop"}( 'edit' ), $wanted ) ) {
			$product->{"set_$text_prop"}( $wanted );
		}
	}
	moc_seed_prop( $product, 'menu_order', $menu_order, 'int' );
	moc_seed_prop( $product, 'category_ids', array( (int) $category->term_id ), 'ints' );
	moc_seed_prop( $product, 'image_id', moc_seed_image_id( $def['image'] ), 'int' );
	moc_seed_prop( $product, 'gallery_image_ids', $gallery, 'ints' );
	moc_seed_prop( $product, 'reviews_allowed', false );
	moc_seed_prop( $product, 'catalog_visibility', 'visible' );
	moc_seed_prop( $product, 'featured', false );
	moc_seed_prop( $product, 'total_sales', (int) $def['total_sales'], 'int' );

	if ( 'simple' === $def['type'] ) {
		moc_seed_prop( $product, 'regular_price', $def['price'] );
		moc_seed_prop( $product, 'sale_price', '' );
		moc_seed_prop( $product, 'manage_stock', false );
		moc_seed_prop( $product, 'stock_status', $def['stock_status'] );
	}
	if ( 'grouped' === $def['type'] ) {
		$children = array();
		foreach ( $def['children'] as $child_sku ) {
			$child_id = (int) wc_get_product_id_by_sku( $child_sku );
			if ( ! $child_id ) {
				WP_CLI::error( sprintf( '%s: child product %s not found – seed it first.', $def['key'], $child_sku ) );
			}
			$children[] = $child_id;
		}
		moc_seed_prop( $product, 'children', $children, 'ints' );
	}

	$wanted_attrs = moc_seed_build_attributes( $def, $data );
	if ( moc_seed_attr_signature( $product->get_attributes( 'edit' ) ) !== moc_seed_attr_signature( $wanted_attrs ) ) {
		$product->set_attributes( $wanted_attrs );
	}

	$changed = $is_new || (bool) $product->get_changes();
	if ( $changed ) {
		$product->save();
	}

	$meta = array( 'moc_seed_key' => $def['key'] );
	if ( ! empty( $def['brew'] ) ) {
		foreach ( array( 'method', 'ratio', 'temp', 'grind', 'time' ) as $field ) {
			$meta[ 'moc_brew_' . $field ] = $def['brew'][ $field ];
		}
		$meta['moc_brew_steps'] = implode( "\n", $def['brew']['steps'] );
	}
	$changed = moc_seed_post_extras( $product->get_id(), $meta, (int) $author ) || $changed;

	$note = '';
	if ( 'variable' === $def['type'] ) {
		$tally = moc_seed_variations( $product, $def, $data );
		if ( $tally['created'] || $tally['updated'] ) {
			WC_Product_Variable::sync( $product->get_id() );
			$changed = true;
		}
		$note = sprintf( ' – variations: %d created, %d updated, %d unchanged', $tally['created'], $tally['updated'], $tally['unchanged'] );
	}
	if ( $changed ) {
		wc_delete_product_transients( $product->get_id() );
	}

	$action = $is_new ? 'created' : ( $changed ? 'updated' : 'unchanged' );
	moc_seed_count( $action );
	WP_CLI::log( sprintf( '• product %s "%s" %s (#%d)%s', $def['sku'], $def['name'], $action, $product->get_id(), $note ) );
}

if ( 'products' === $moc_seed_step ) {
	$moc_author = moc_seed_author_id();
	foreach ( array_values( $moc_seed_data['products'] ) as $moc_i => $moc_def ) {
		if ( '' !== $moc_seed_type && $moc_def['type'] !== $moc_seed_type ) {
			continue;
		}
		moc_seed_product( $moc_def, $moc_seed_data, $moc_author, $moc_i );
	}
	moc_seed_summary( 'Products' );
} elseif ( 'taxonomies' === $moc_seed_step ) {
	foreach ( $moc_seed_data['attributes'] as $moc_attr ) {
		$moc_tax = moc_seed_attribute( $moc_attr );
		foreach ( array_values( $moc_attr['terms'] ) as $moc_i => $moc_term ) {
			moc_seed_term( $moc_tax, $moc_term['slug'], $moc_term['name'], '', $moc_i );
		}
	}
	moc_seed_categories( $moc_seed_data['categories'] );
	WP_CLI::success( sprintf( 'Attributes: %d, categories: %d checked.', count( $moc_seed_data['attributes'] ), count( $moc_seed_data['categories'] ) ) );
} else {
	WP_CLI::error( sprintf( 'Unknown step "%s".', $moc_seed_step ) );
}
