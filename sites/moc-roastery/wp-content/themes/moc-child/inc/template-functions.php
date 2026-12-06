<?php
/**
 * Template helpers for the Mộc Roastery child theme (display only).
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline icon from the sprite (template-parts/icons.php). Decorative: hidden from assistive tech.
 *
 * @param string $name      Icon name without the "i-" prefix, e.g. "search".
 * @param string $css_class Extra classes, e.g. "icon--sm".
 * @return string
 */
function moc_child_icon( $name, $css_class = '' ) {
	return sprintf(
		'<svg class="icon %1$s" aria-hidden="true" focusable="false"><use href="#i-%2$s"></use></svg>',
		esc_attr( $css_class ),
		esc_attr( $name )
	);
}

/**
 * Allowed markup for echoing moc_child_icon() through wp_kses().
 *
 * @return array
 */
function moc_child_icon_kses() {
	return array(
		'svg' => array(
			'class'       => true,
			'aria-hidden' => true,
			'focusable'   => true,
		),
		'use' => array( 'href' => true ),
	);
}

/**
 * Print an icon.
 *
 * @param string $name      Icon name.
 * @param string $css_class Extra classes.
 * @return void
 */
function moc_child_the_icon( $name, $css_class = '' ) {
	echo wp_kses( moc_child_icon( $name, $css_class ), moc_child_icon_kses() );
}

/**
 * Checkout uses a compact header/footer (design DR-09) – not on the thank-you page.
 *
 * @return bool
 */
function moc_child_is_compact_checkout() {
	return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' );
}

/**
 * Free shipping threshold shared with the cart progress bar: the "Minimum order amount" of WooCommerce's
 * Free shipping method, read by moc-core (BE-MOC-03). 0 = no free shipping by order amount.
 *
 * @return float
 */
function moc_child_free_shipping_threshold() {
	return function_exists( 'moc_core_free_shipping_threshold' ) ? (float) moc_core_free_shipping_threshold() : 0.0;
}

/**
 * Amount as short text, "$50".
 *
 * @param float $amount Amount.
 * @return string Plain text.
 */
function moc_child_format_amount( $amount ) {
	if ( function_exists( 'moc_core_format_amount' ) ) {
		return moc_core_format_amount( $amount );
	}
	return wp_strip_all_tags( html_entity_decode( wc_price( $amount, array( 'decimals' => 0 ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Order handling time ("48 hours") from Settings › Mộc Roastery (moc-core, BE-MOC-04).
 *
 * @return string Plain text.
 */
function moc_child_handling_time() {
	return function_exists( 'moc_core_handling_time' ) ? moc_core_handling_time() : __( '48 hours', 'moc' );
}

/**
 * One value of Settings › Mộc Roastery (moc-core), or $fallback without the plugin.
 *
 * @param string $key      Setting key.
 * @param string $fallback Value when moc-core is not active.
 * @return string
 */
function moc_child_site_setting( $key, $fallback = '' ) {
	return function_exists( 'moc_core_setting' ) ? (string) moc_core_setting( $key ) : $fallback;
}

/**
 * A message of Settings › Mộc Roastery as plain text (inline shortcodes expanded), or $fallback without moc-core.
 *
 * @param string $key      Setting key.
 * @param string $fallback Text when moc-core is not active.
 * @return string Plain text (escape on output).
 */
function moc_child_setting_text( $key, $fallback = '' ) {
	return function_exists( 'moc_core_setting_text' ) ? moc_core_setting_text( $key ) : $fallback;
}

/**
 * Brand link of the header and footer (BE-MOC-08): the custom logo (Appearance › Customize › Site Identity ›
 * Logo) when one is set, else the bean mark + the Site Title (Settings › General): first word large, the rest
 * small ("Mộc" / "Roastery").
 *
 * @return void
 */
function moc_child_the_brand() {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	$name  = trim( html_entity_decode( wp_strip_all_tags( get_bloginfo( 'name' ) ), ENT_QUOTES, 'UTF-8' ) );
	$parts = preg_split( '/\s+/u', $name, 2 );
	?>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<svg class="brand__mark" aria-hidden="true" focusable="false"><use href="#mark"></use></svg>
		<span class="brand__name"><?php echo esc_html( (string) $parts[0] ) . ( ! empty( $parts[1] ) ? '<small> ' . esc_html( $parts[1] ) . '</small>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both parts escaped. ?></span><span class="screen-reader-text"><?php esc_html_e( ', home', 'moc' ); ?></span>
	</a>
	<?php
}

/**
 * Announcement bar content (moc-core), or null when it is off or moc-core is not active.
 *
 * @return array{text: string, extra: string, link: string}|null
 */
function moc_child_announcement() {
	return function_exists( 'moc_core_announcement' ) ? moc_core_announcement() : null;
}

/**
 * Attachment ID of an image imported by the seed (meta `moc_seed_key` = img-<name>), 0 when missing.
 *
 * @param string $name Image file name without extension, e.g. "beans-closeup".
 * @return int
 */
function moc_child_image_id( $name ) {
	static $cache = array();
	if ( ! isset( $cache[ $name ] ) ) {
		$ids            = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'meta_key'       => 'moc_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one indexed lookup per image, cached.
				'meta_value'     => 'img-' . $name, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);
		$cache[ $name ] = $ids ? (int) $ids[0] : 0;
	}
	return $cache[ $name ];
}

/**
 * Header cart link (icon, item count, total ≥ 1024 px). Also returned as an AJAX fragment.
 *
 * @return string
 */
function moc_child_cart_link() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return '';
	}
	$count = (int) WC()->cart->get_cart_contents_count();
	$total = wp_strip_all_tags( html_entity_decode( WC()->cart->get_cart_subtotal(), ENT_QUOTES, 'UTF-8' ) );

	// The link's name is its own text ("Cart, 2 items, $54.00"): the visible count and total are part of it,
	// so the name always contains what is on screen (LAY-010, axe label-content-name-mismatch).
	$html  = '<a class="icon-btn moc-cart-link" href="' . esc_url( wc_get_cart_url() ) . '">';
	$html .= moc_child_icon( 'shopping-bag' );
	$html .= '<span class="screen-reader-text">' . esc_html__( 'Cart,', 'moc' ) . ' </span>';
	if ( $count > 0 ) {
		$html .= '<span class="cart-count">' . esc_html( (string) $count ) . '</span>';
		$html .= '<span class="screen-reader-text"> ' . esc_html( _n( 'item,', 'items,', $count, 'moc' ) ) . ' </span>';
	} else {
		$html .= '<span class="screen-reader-text">' . esc_html__( 'empty,', 'moc' ) . ' </span>';
	}
	$html .= '<span class="cart-total">' . esc_html( $total ) . '</span>';
	$html .= '</a>';
	return $html;
}

/**
 * Allowed markup for the cart link.
 *
 * @return array
 */
function moc_child_cart_link_kses() {
	return array_merge(
		moc_child_icon_kses(),
		array(
			'a'    => array(
				'class'      => true,
				'href'       => true,
				'aria-label' => true,
			),
			'span' => array(
				'class'       => true,
				'aria-hidden' => true,
			),
		)
	);
}

/**
 * Add a chevron to top-level primary menu items that have a submenu (desktop navigation).
 *
 * @param string   $title Item title.
 * @param WP_Post  $item  Menu item.
 * @param stdClass $args  wp_nav_menu() arguments.
 * @param int      $depth Depth.
 * @return string
 */
function moc_child_menu_chevron( $title, $item, $args, $depth ) {
	if ( 0 === $depth && isset( $args->menu_class ) && 'moc-nav__list' === $args->menu_class && in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		$title .= moc_child_icon( 'chevron-down', 'icon--sm' );
	}
	return $title;
}
add_filter( 'nav_menu_item_title', 'moc_child_menu_chevron', 10, 4 );

/**
 * Table blocks scroll sideways on narrow screens: make the scrolling box reachable and named for keyboard
 * and screen reader users (LAY-011, axe scrollable-region-focusable).
 *
 * @param string $html  Block HTML.
 * @param array  $block Block data.
 * @return string
 */
function moc_child_table_region( $html, $block = array() ) {
	unset( $block );
	if ( ! is_string( $html ) || false === strpos( $html, '<figure' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$label = '';
	if ( preg_match( '#<figcaption[^>]*>(.*?)</figcaption>#is', $html, $m ) ) {
		$label = wp_strip_all_tags( $m[1] );
	} elseif ( preg_match( '#<th[^>]*>(.*?)</th>#is', $html, $m ) ) {
		/* translators: %s: first column heading of a table. */
		$label = sprintf( __( 'Table: %s', 'moc' ), wp_strip_all_tags( $m[1] ) );
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag( 'figure' ) ) {
		$tags->set_attribute( 'tabindex', '0' );
		$tags->set_attribute( 'role', 'region' );
		$tags->set_attribute( 'aria-label', '' !== trim( $label ) ? trim( $label ) : __( 'Table', 'moc' ) );
	}
	return $tags->get_updated_html();
}
add_filter( 'render_block_core/table', 'moc_child_table_region', 10, 2 );

/**
 * Brew guides: the "At a glance" list (`**Ratio:** …`, `**Water:** …`, `**Grind:** …`, `**Time:** …`) is
 * shown as the four spec tiles of design/wireframes/brew-guide.html, icon + label + value (LAY-025).
 * Content stays a plain list in the editor; any other list is left alone.
 *
 * @param string $html  Block HTML.
 * @param array  $block Block data.
 * @return string
 */
function moc_child_glance_specs( $html, $block = array() ) {
	unset( $block );
	if ( ! is_string( $html ) || false === strpos( $html, '<strong>' ) || ! is_page() ) {
		return $html;
	}
	$icons = array(
		'ratio' => 'scale',
		'water' => 'thermometer',
		'grind' => 'coffee',
		'time'  => 'timer',
		'dose'  => 'scale',
	);
	if ( ! preg_match_all( '#<li>\s*<strong>([^<:]{2,20}):</strong>\s*(.*?)</li>#s', $html, $items, PREG_SET_ORDER ) || count( $items ) < 3 || count( $items ) !== substr_count( $html, '<li' ) ) {
		return $html;
	}
	$out = '<dl class="specs specs--glance">';
	foreach ( $items as $item ) {
		$key = strtolower( trim( $item[1] ) );
		if ( ! isset( $icons[ $key ] ) ) {
			return $html;
		}
		$out .= '<div><dt>' . moc_child_icon( $icons[ $key ], 'icon--sm' ) . esc_html( trim( $item[1] ) ) . '</dt><dd>' . wp_kses_post( trim( $item[2] ) ) . '</dd></div>';
	}
	return $out . '</dl>';
}
add_filter( 'render_block_core/list', 'moc_child_glance_specs', 10, 2 );

/**
 * Product search form (one row: input + button), used in the header and on the 404 page.
 *
 * @param string $id    Input ID.
 * @param string $label Visible label ('' = screen-reader only "Search products").
 * @return void
 */
function moc_child_product_search_form( $id, $label = '' ) {
	$visible = '' !== $label;
	?>
	<form class="moc-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="<?php echo $visible ? 'label' : 'screen-reader-text'; ?>" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $visible ? $label : __( 'Search products', 'moc' ) ); ?></label>
		<div class="inline-form">
			<input id="<?php echo esc_attr( $id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'e.g. Da Lat Honey', 'moc' ); ?>" autocomplete="off">
			<input type="hidden" name="post_type" value="product">
			<button class="btn btn--primary" type="submit"><?php esc_html_e( 'Search', 'moc' ); ?></button>
		</div>
	</form>
	<?php
}

/**
 * Mini-cart dropdown under the header cart link (≥ 1024 px, on hover/focus). Not on the cart
 * and checkout pages, where the full cart is already on screen. The panel content
 * (div.widget_shopping_cart_content) is refreshed by WooCommerce cart fragments.
 *
 * @return bool
 */
function moc_child_show_mini_cart_panel() {
	return function_exists( 'woocommerce_mini_cart' ) && ! is_cart() && ! is_checkout();
}
