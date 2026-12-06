<?php
/**
 * Mộc Roastery – pages, reading settings and menus (run by seed/seed.sh with `wp eval-file`).
 *
 * Usage: wp eval-file seed-pages.php <path to seed/data> [force]
 *
 * - Content pages come from data/pages/*.md (front matter + a small Markdown subset, converted to blocks; a line
 *   that is a self-closing moc block, e.g. <!-- wp:moc/child-pages /-->, is kept as is). A page whose front matter
 *   has `blocks: <file>.json` (the home page) is made of the moc-core blocks listed in that file instead
 *   (placeholders {{image:name}}, {{url:/path/}}, {{shop}} are resolved here). `excerpt:` sets the page excerpt.
 *   Business values in the text are values from Site settings, written {{token:key}} (free_shipping_threshold,
 *   free_shipping_threshold@Zone name, handling_time, address, email, hours – BE-MOC-R3-01): saved as the token
 *   the editor's "Insert value from Site settings" button makes, so the block editor shows the value (not a
 *   shortcode) and the front end follows WooCommerce / Settings › Mộc Roastery. The old shortcodes still work.
 * - The WooCommerce pages (Shop, Cart, Checkout, My account) are adopted: title, author, order, excerpt (the Shop
 *   lead, BE-MOC-15) and meta only – their content (shortcodes) belongs to seed/setup-woo.php.
 * - Every page is published, closed to comments and owned by the fictional author linh.pham.
 * - Menus "Primary", "Footer" and "Learn" are created once (items are never removed) and assigned to the
 *   `primary`, `moc_footer` and `footer-learn` locations (a location already set in wp-admin is not changed).
 *
 * Idempotent: pages are matched by `moc_seed_key` (then by path, e.g. WordPress' draft Privacy Policy),
 * and only saved when the hash of their seeded fields changes. A page edited in wp-admin since the last seed
 * (its fields no longer match the stored hash) is kept as it is and reported – pass "force" as the second
 * argument to overwrite it with the seed data. Nothing is deleted.
 *
 * @package Moc_Roastery_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/lib.php';

$moc_pages_args = isset( $args ) && is_array( $args ) ? $args : array();
$moc_pages_dir  = isset( $moc_pages_args[0] ) ? rtrim( (string) $moc_pages_args[0], '/' ) : '';
if ( ! defined( 'MOC_SEED_FORCE' ) ) {
	define( 'MOC_SEED_FORCE', isset( $moc_pages_args[1] ) && 'force' === $moc_pages_args[1] );
}
$moc_pages_site = moc_seed_json( $moc_pages_dir . '/site.json' );

// moc_seed_tokens() ({{token:key}} → token with the current value) is in lib.php (also used by seed-products.php).

/**
 * Inline Markdown: escape, then values from Site settings, **bold** and [links](/path/) (site-relative paths
 * become absolute).
 *
 * @param string $text Raw text.
 * @return string HTML.
 */
function moc_seed_md_inline( $text ) {
	$text = htmlspecialchars( $text, ENT_NOQUOTES, 'UTF-8' );
	$text = moc_seed_tokens( $text );
	$text = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );
	return preg_replace_callback(
		'/\[([^\]]+)\]\(([^)\s]+)\)/',
		function ( $m ) {
			$url = 0 === strpos( $m[2], '/' ) ? home_url( $m[2] ) : $m[2];
			return '<a href="' . esc_url( $url ) . '">' . $m[1] . '</a>';
		},
		$text
	);
}

/**
 * Convert the Markdown subset used in data/pages (## / ### headings, "- " and "1. " lists, | tables |,
 * a paragraph that is a single link = button, a shortcode on its own line, paragraphs) to block markup.
 *
 * @param string $md Markdown.
 * @return string Block markup.
 */
function moc_seed_md_blocks( $md ) {
	$out = array();
	foreach ( preg_split( "/\n\s*\n/", trim( $md ) ) as $chunk ) {
		$lines = array_map( 'trim', explode( "\n", trim( $chunk ) ) );
		$first = $lines[0];

		if ( 1 === count( $lines ) && preg_match( '#^<!-- wp:moc/[a-z0-9-]+( \{.*\})? /-->$#', $first ) ) {
			$out[] = $first;
			continue;
		}
		if ( 1 === count( $lines ) && preg_match( '/^\[moc_[a-z_]+[^\]]*\]$/', $first ) ) {
			$out[] = "<!-- wp:shortcode -->\n" . $first . "\n<!-- /wp:shortcode -->";
			continue;
		}
		if ( 1 === count( $lines ) && preg_match( '/^(#{2,3}) (.+)$/', $first, $h ) ) {
			$level = strlen( $h[1] );
			$attrs = 2 === $level ? '' : ' {"level":' . $level . '}';
			$out[] = "<!-- wp:heading$attrs -->\n<h$level class=\"wp-block-heading\">" . moc_seed_md_inline( $h[2] ) . "</h$level>\n<!-- /wp:heading -->";
			continue;
		}
		if ( 1 === count( $lines ) && preg_match( '/^\[([^\]]+)\]\(([^)\s]+)\)$/', $first, $b ) ) {
			$url   = 0 === strpos( $b[2], '/' ) ? home_url( $b[2] ) : $b[2];
			$out[] = "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . esc_url( $url ) . '">' . htmlspecialchars( $b[1], ENT_NOQUOTES, 'UTF-8' ) . "</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";
			continue;
		}
		if ( ! array_filter( $lines, fn( $l ) => 0 !== strpos( $l, '- ' ) ) ) {
			$items = array_map( fn( $l ) => "<!-- wp:list-item -->\n<li>" . moc_seed_md_inline( substr( $l, 2 ) ) . "</li>\n<!-- /wp:list-item -->", $lines );
			$out[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( "\n\n", $items ) . "</ul>\n<!-- /wp:list -->";
			continue;
		}
		if ( ! array_filter( $lines, fn( $l ) => ! preg_match( '/^\d+\. /', $l ) ) ) {
			$items = array_map( fn( $l ) => "<!-- wp:list-item -->\n<li>" . moc_seed_md_inline( preg_replace( '/^\d+\. /', '', $l ) ) . "</li>\n<!-- /wp:list-item -->", $lines );
			$out[] = "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">" . implode( "\n\n", $items ) . "</ol>\n<!-- /wp:list -->";
			continue;
		}
		if ( ! array_filter( $lines, fn( $l ) => 0 !== strpos( $l, '|' ) ) ) {
			$rows = array();
			foreach ( $lines as $l ) {
				if ( preg_match( '/^\|[\s\-:|]+\|$/', $l ) ) {
					continue; // Separator row.
				}
				$rows[] = array_map( 'trim', explode( '|', trim( $l, '|' ) ) );
			}
			$head  = array_shift( $rows );
			$thead = '<thead><tr>' . implode( '', array_map( fn( $c ) => '<th>' . moc_seed_md_inline( $c ) . '</th>', $head ) ) . '</tr></thead>';
			$tbody = '<tbody>' . implode( '', array_map( fn( $r ) => '<tr>' . implode( '', array_map( fn( $c ) => '<td>' . moc_seed_md_inline( $c ) . '</td>', $r ) ) . '</tr>', $rows ) ) . '</tbody>';
			$out[] = "<!-- wp:table -->\n<figure class=\"wp-block-table\"><table>$thead$tbody</table></figure>\n<!-- /wp:table -->";
			continue;
		}
		$out[] = "<!-- wp:paragraph -->\n<p>" . moc_seed_md_inline( implode( ' ', $lines ) ) . "</p>\n<!-- /wp:paragraph -->";
	}
	return implode( "\n\n", $out );
}

/**
 * Read a page file: `key: value` front matter + Markdown body.
 *
 * @param string $file Path.
 * @return array{0: array<string,string>, 1: string}
 */
function moc_seed_md_read( $file ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local seed file.
	$raw = str_replace( "\r", '', (string) file_get_contents( $file ) );
	if ( ! preg_match( '/\A---\n(.*?)\n---\n(.*)\z/s', $raw, $m ) ) {
		WP_CLI::error( sprintf( 'No front matter in %s', basename( $file ) ) );
	}
	$meta = array();
	foreach ( explode( "\n", $m[1] ) as $line ) {
		if ( '' === trim( $line ) || false === strpos( $line, ':' ) ) {
			continue;
		}
		list( $key, $value ) = explode( ':', $line, 2 );
		// Split at the first colon only; a value may be wrapped in double quotes (valid YAML when it contains ": ").
		$value = trim( $value );
		if ( strlen( $value ) >= 2 && '"' === $value[0] && '"' === substr( $value, -1 ) ) {
			$value = str_replace( '\\"', '"', substr( $value, 1, -1 ) );
		}
		$meta[ trim( $key ) ] = $value;
	}
	return array( $meta, $m[2] );
}

/**
 * Create or update one page; saved only when the seeded fields change (hash in `moc_seed_hash`).
 *
 * @param string $key     Seed key.
 * @param array  $postarr Fields for wp_insert_post (post_name required).
 * @param array  $meta    Extra post meta.
 * @param int    $id      Known page ID (WooCommerce pages) or 0 to look it up.
 * @return int Page ID.
 */
function moc_seed_page( $key, array $postarr, array $meta, $id = 0 ) {
	if ( ! $id ) {
		$id = moc_seed_find( $key, 'page' );
	}
	if ( ! $id && isset( $postarr['post_name'] ) ) {
		$path     = isset( $postarr['_path'] ) ? $postarr['_path'] : $postarr['post_name'];
		$existing = get_page_by_path( $path, OBJECT, 'page' );
		if ( $existing ) {
			$id = (int) $existing->ID;
			WP_CLI::log( sprintf( '• page "%s" (#%d) exists without a seed key – adopted', $path, $id ) );
		}
	}
	unset( $postarr['_path'] );

	$postarr += array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);
	$hash = md5( (string) wp_json_encode( array( $postarr, $meta ) ) );

	if ( $id && get_post_meta( $id, 'moc_seed_hash', true ) === $hash && 'publish' === get_post_status( $id ) ) {
		moc_seed_count( 'unchanged' );
		return $id;
	}

	// Edited in wp-admin since the last seed? Then keep the admin's version (unless "force").
	$stored = $id ? (string) get_post_meta( $id, 'moc_seed_hash', true ) : '';
	if ( '' !== $stored && ! MOC_SEED_FORCE && ! moc_seed_page_untouched( $id, $postarr, $meta, $stored ) ) {
		moc_seed_count( 'kept' );
		WP_CLI::warning( sprintf( 'page "%s" (#%d) was edited in wp-admin after the last seed – kept as it is (seed changes not applied; run seed-pages.php with "force" to overwrite).', get_the_title( $id ), $id ) );
		return $id;
	}

	if ( $id ) {
		$postarr['ID'] = $id;
		$result        = wp_update_post( wp_slash( $postarr ), true );
		$action        = 'updated';
	} else {
		$result = wp_insert_post( wp_slash( $postarr ), true );
		$action = 'created';
	}
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( sprintf( '%s: %s', $key, $result->get_error_message() ) );
	}
	$id = (int) $result;
	foreach ( $meta as $meta_key => $value ) {
		if ( '_thumbnail_id' === $meta_key && ! $value ) {
			continue;
		}
		update_post_meta( $id, $meta_key, $value );
	}
	update_post_meta( $id, 'moc_seed_key', $key );
	update_post_meta( $id, 'moc_seed_hash', $hash );
	moc_seed_count( $action );
	WP_CLI::log( sprintf( '• page "%s" %s (#%d)', get_the_title( $id ), $action, $id ) );
	return $id;
}

/**
 * Whether a page still holds exactly what the seed wrote last time: its current fields and meta, read from the
 * database in the shape of $postarr / $meta, hash to the stored `moc_seed_hash`. Fields the seed data gained
 * later (post_excerpt) are also tried without, for pages seeded before they existed.
 *
 * @param int    $id      Page ID.
 * @param array  $postarr Seeded fields (new values; only the keys and value types are used).
 * @param array  $meta    Seeded meta.
 * @param string $stored  Stored hash.
 * @return bool
 */
function moc_seed_page_untouched( $id, array $postarr, array $meta, $stored ) {
	$post = get_post( $id );
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	$current = array();
	foreach ( $postarr as $key => $value ) {
		$db              = isset( $post->$key ) ? $post->$key : '';
		$current[ $key ] = is_int( $value ) ? (int) $db : (string) $db;
	}
	$current_meta = array();
	foreach ( $meta as $key => $value ) {
		$db                   = get_post_meta( $id, $key, true );
		$current_meta[ $key ] = is_int( $value ) ? (int) $db : (string) $db;
	}
	$shapes = array( $current );
	if ( array_key_exists( 'post_excerpt', $current ) && '' === $current['post_excerpt'] ) {
		$older = $current;
		unset( $older['post_excerpt'] );
		$shapes[] = $older;
	}
	foreach ( $shapes as $shape ) {
		if ( md5( (string) wp_json_encode( array( $shape, $current_meta ) ) ) === $stored ) {
			return true;
		}
	}
	return false;
}

/**
 * Resolve the placeholders of a block data file: {{image:name}} → attachment ID (int), {{url:/path/}} → absolute
 * URL, {{shop}} → the WooCommerce Shop page URL.
 *
 * @param mixed $value Value.
 * @return mixed
 */
function moc_seed_block_value( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'moc_seed_block_value', $value );
	}
	if ( ! is_string( $value ) ) {
		return $value;
	}
	if ( preg_match( '/^\{\{image:([a-z0-9-]+)\}\}$/', $value, $m ) ) {
		return moc_seed_image_id( $m[1] );
	}
	if ( '{{shop}}' === $value ) {
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	}
	if ( preg_match( '/^\{\{url:(\/[^}]*)\}\}$/', $value, $m ) ) {
		return home_url( $m[1] );
	}
	return moc_seed_tokens( $value );
}

/**
 * Parsed-block array of one block of a data file ({ name, attrs, innerBlocks }), for serialize_block().
 *
 * @param array $def Block definition.
 * @return array
 */
function moc_seed_block( array $def ) {
	if ( empty( $def['name'] ) || ! WP_Block_Type_Registry::get_instance()->is_registered( $def['name'] ) ) {
		WP_CLI::error( sprintf( 'Block %s is not registered (is moc-core active?).', isset( $def['name'] ) ? $def['name'] : '?' ) );
	}
	$inner   = array_map( 'moc_seed_block', isset( $def['innerBlocks'] ) ? (array) $def['innerBlocks'] : array() );
	$content = array();
	if ( $inner ) {
		// Same whitespace as the block editor: a parent that saves only its children.
		$content[] = "
";
		foreach ( array_keys( $inner ) as $i ) {
			if ( $i > 0 ) {
				$content[] = "

";
			}
			$content[] = null;
		}
		$content[] = "
";
	}
	return array(
		'blockName'    => $def['name'],
		'attrs'        => moc_seed_block_value( isset( $def['attrs'] ) ? (array) $def['attrs'] : array() ),
		'innerBlocks'  => $inner,
		'innerHTML'    => implode( '', array_filter( $content, 'is_string' ) ),
		'innerContent' => $content,
	);
}

/**
 * Page content made of moc-core blocks (front matter `blocks: home.json`, QC-BACKEND BE-MOC-11): the blocks of
 * the data file, serialized like the block editor saves them.
 *
 * @param string $file Data file (JSON list of blocks).
 * @return string Block markup.
 */
function moc_seed_blocks_content( $file ) {
	return implode( "

", array_map( 'serialize_block', array_map( 'moc_seed_block', moc_seed_json( $file ) ) ) );
}

$moc_author = moc_seed_author_id();
$moc_pages  = array(); // slug => ID.

/*
 * 1) Content pages from data/pages/*.md – parents first.
 */
$moc_defs = array();
foreach ( glob( $moc_pages_dir . '/pages/*.md' ) as $moc_file ) {
	list( $moc_m, $moc_body ) = moc_seed_md_read( $moc_file );
	foreach ( array( 'key', 'title', 'slug' ) as $moc_req ) {
		if ( empty( $moc_m[ $moc_req ] ) ) {
			WP_CLI::error( sprintf( '%s: front matter "%s" is missing.', basename( $moc_file ), $moc_req ) );
		}
	}
	$moc_defs[] = array( $moc_m, $moc_body );
}
usort( $moc_defs, fn( $a, $b ) => (int) ! empty( $a[0]['parent'] ) <=> (int) ! empty( $b[0]['parent'] ) );

foreach ( $moc_defs as list( $moc_m, $moc_body ) ) {
	$moc_parent = 0;
	if ( ! empty( $moc_m['parent'] ) ) {
		if ( empty( $moc_pages[ $moc_m['parent'] ] ) ) {
			WP_CLI::error( sprintf( 'Parent page %s of %s not seeded.', $moc_m['parent'], $moc_m['slug'] ) );
		}
		$moc_parent = $moc_pages[ $moc_m['parent'] ];
	}
	$moc_postarr = array(
		'post_title'   => $moc_m['title'],
		'post_name'    => $moc_m['slug'],
		'_path'        => ( $moc_parent ? $moc_m['parent'] . '/' : '' ) . $moc_m['slug'],
		'post_content' => ! empty( $moc_m['blocks'] ) ? moc_seed_blocks_content( $moc_pages_dir . '/pages/' . basename( $moc_m['blocks'] ) ) : moc_seed_md_blocks( $moc_body ),
		'post_author'  => $moc_author,
		'post_parent'  => $moc_parent,
		'menu_order'   => isset( $moc_m['order'] ) ? (int) $moc_m['order'] : 0,
	);
	if ( isset( $moc_m['excerpt'] ) ) {
		// Summary shown by the moc/child-pages block (Brew Guides, BE-MOC-10).
		$moc_postarr['post_excerpt'] = $moc_m['excerpt'];
	}
	$moc_pages[ $moc_m['slug'] ] = moc_seed_page(
		$moc_m['key'],
		$moc_postarr,
		array(
			'moc_meta_description' => isset( $moc_m['description'] ) ? $moc_m['description'] : '',
			'_thumbnail_id'        => ! empty( $moc_m['image'] ) ? moc_seed_image_id( $moc_m['image'] ) : 0,
		)
	);
}

/*
 * 2) WooCommerce pages: adopt (no content change).
 */
foreach ( $moc_pages_site['woo_pages'] as $moc_wp ) {
	$moc_id = (int) get_option( $moc_wp['option'] );
	if ( ! $moc_id || ! get_post( $moc_id ) ) {
		WP_CLI::error( sprintf( '%s is not set – run seed/setup.sh first.', $moc_wp['option'] ) );
	}
	$moc_pages[ get_post_field( 'post_name', $moc_id ) ] = moc_seed_page(
		$moc_wp['key'],
		array(
			'post_title'  => $moc_wp['title'],
			'post_author' => $moc_author,
			'menu_order'  => (int) $moc_wp['order'],
		) + ( isset( $moc_wp['excerpt'] ) ? array( 'post_excerpt' => $moc_wp['excerpt'] ) : array() ),
		array( 'moc_meta_description' => $moc_wp['description'] ),
		$moc_id
	);
}

/*
 * 3) Reading settings: static front page, no posts page, privacy page.
 */
$moc_options = array(
	'show_on_front'              => 'page',
	'page_on_front'              => $moc_pages[ $moc_pages_site['front_page'] ],
	'page_for_posts'             => 0,
	'wp_page_for_privacy_policy' => $moc_pages[ $moc_pages_site['privacy_page'] ],
);
foreach ( $moc_options as $moc_opt => $moc_val ) {
	if ( (string) get_option( $moc_opt ) !== (string) $moc_val ) {
		update_option( $moc_opt, $moc_val );
		WP_CLI::log( sprintf( '• option %s = %s', $moc_opt, $moc_val ) );
	}
}

/*
 * 4) Menus: created once with their items, then assigned to the theme locations.
 */
$moc_locations = (array) get_theme_mod( 'nav_menu_locations', array() );
foreach ( $moc_pages_site['menus'] as $moc_location => $moc_menu ) {
	$moc_obj = wp_get_nav_menu_object( $moc_menu['name'] );
	if ( $moc_obj && wp_get_nav_menu_items( $moc_obj->term_id ) ) {
		$moc_menu_id = (int) $moc_obj->term_id;
		moc_seed_count( 'unchanged' );
	} else {
		$moc_menu_id = $moc_obj ? (int) $moc_obj->term_id : (int) wp_create_nav_menu( $moc_menu['name'] );
		// Items are appended in order (parent first, then its children).
		$moc_add = function ( $item, $parent ) use ( &$moc_add, $moc_menu_id, $moc_pages ) {
			$data = array(
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $parent,
			);
			if ( 'page' === $item['type'] ) {
				if ( empty( $moc_pages[ $item['slug'] ] ) ) {
					WP_CLI::error( sprintf( 'Menu item: page %s not seeded.', $item['slug'] ) );
				}
				$data += array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $moc_pages[ $item['slug'] ],
					'menu-item-title'     => $item['title'],
				);
			} else {
				$term = get_term_by( 'slug', $item['slug'], $item['type'] );
				if ( ! $term ) {
					WP_CLI::error( sprintf( 'Menu item: term %s/%s not found.', $item['type'], $item['slug'] ) );
				}
				$data += array(
					'menu-item-type'      => 'taxonomy',
					'menu-item-object'    => $item['type'],
					'menu-item-object-id' => (int) $term->term_id,
				);
			}
			$item_id = wp_update_nav_menu_item( $moc_menu_id, 0, $data );
			if ( is_wp_error( $item_id ) ) {
				WP_CLI::error( $item_id->get_error_message() );
			}
			$children = isset( $item['children'] ) ? $item['children'] : array();
			foreach ( $children as $child ) {
				$moc_add( $child, (int) $item_id );
			}
		};
		foreach ( $moc_menu['items'] as $moc_item ) {
			$moc_add( $moc_item, 0 );
		}
		moc_seed_count( 'created' );
		WP_CLI::log( sprintf( '• menu "%s" created (#%d)', $moc_menu['name'], $moc_menu_id ) );
	}
	// Assign only an empty location (or one pointing to a menu that no longer exists): keep the admin's choice.
	if ( empty( $moc_locations[ $moc_location ] ) || ! wp_get_nav_menu_object( (int) $moc_locations[ $moc_location ] ) ) {
		$moc_locations[ $moc_location ] = $moc_menu_id;
	}
}
if ( get_theme_mod( 'nav_menu_locations' ) !== $moc_locations ) {
	set_theme_mod( 'nav_menu_locations', $moc_locations );
	WP_CLI::log( '• menu locations assigned' );
}

moc_seed_summary( 'Pages and menus' );
