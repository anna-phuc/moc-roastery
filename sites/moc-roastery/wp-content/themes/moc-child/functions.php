<?php
/**
 * Mộc Roastery child theme bootstrap.
 *
 * Display only: templates, styles, scripts and WooCommerce display hooks. Product meta,
 * shortcodes, filters logic and forms live in the moc-core plugin.
 *
 * Storefront already enqueues this theme's style.css (handle `storefront-child-style`,
 * versioned with the child theme Version header), so only extra assets are added here.
 * The Storefront header and footer are replaced by header.php / footer.php of this theme.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

define( 'MOC_CHILD_VERSION', '0.11.0' );

require_once get_stylesheet_directory() . '/inc/template-functions.php';
require_once get_stylesheet_directory() . '/inc/product-card.php';
require_once get_stylesheet_directory() . '/inc/shop.php';
require_once get_stylesheet_directory() . '/inc/product.php';
require_once get_stylesheet_directory() . '/inc/checkout.php';
require_once get_stylesheet_directory() . '/inc/motion.php';
require_once get_stylesheet_directory() . '/inc/performance.php';

/**
 * Translations, menu locations.
 *
 * @return void
 */
function moc_child_setup() {
	load_child_theme_textdomain( 'moc', get_stylesheet_directory() . '/languages' );
	register_nav_menus(
		array(
			'moc_footer'   => __( 'Footer (policies)', 'moc' ),
			'footer-learn' => __( 'Footer – Learn column', 'moc' ),
		)
	);
}
add_action( 'after_setup_theme', 'moc_child_setup' );

/**
 * After Storefront's setup:
 * - Custom logo (Appearance › Customize › Site Identity › Logo, BE-MOC-08): header and footer print it instead of
 *   the bean mark + site title when one is chosen.
 * - Block editor styles (WYSIWYG, minor-fix brief A5): the theme CSS (self-hosted fonts) + a few editor-only
 *   rules, instead of Storefront's editor CSS that loads Google Fonts.
 *
 * @return void
 */
function moc_child_setup_late() {
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 112,
			'width'       => 320,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'editor-styles' );
	remove_editor_styles();
	add_editor_style( array( moc_child_stylesheet_relative( 'main' ), 'assets/css/editor.css' ) );
}
add_action( 'after_setup_theme', 'moc_child_setup_late', 20 );

/**
 * Theme stylesheet path relative to the theme folder (the minified copy when moc_child_stylesheet() uses it).
 *
 * @param string $name File name without extension.
 * @return string
 */
function moc_child_stylesheet_relative( $name ) {
	return 'assets/css/' . basename( moc_child_stylesheet( $name )['path'] );
}

/**
 * Storefront's widget areas are not printed by this theme (header.php / footer.php replace Storefront's), so they
 * are removed from Appearance › Widgets (BE-MOC-12).
 *
 * @return void
 */
function moc_child_unregister_sidebars() {
	foreach ( array( 'sidebar-1', 'header-1', 'footer-1', 'footer-2', 'footer-3', 'footer-4' ) as $sidebar ) {
		unregister_sidebar( $sidebar );
	}
}
add_action( 'widgets_init', 'moc_child_unregister_sidebars', 20 );

/**
 * Custom logo image: never lazy-loaded (top of every page) but not fetched before the hero photo (the LCP image
 * keeps the only fetchpriority="high"); alt = the site name (the link goes home); a small `sizes` (it is shown at
 * most 240 px wide, see .custom-logo in main.css).
 *
 * @param array $attr Image attributes.
 * @return array
 */
function moc_child_custom_logo_attributes( $attr ) {
	$attr['loading']       = false;
	$attr['fetchpriority'] = 'auto';
	$attr['decoding']      = 'async';
	$attr['alt']           = html_entity_decode( wp_strip_all_tags( get_bloginfo( 'name' ) ), ENT_QUOTES, 'UTF-8' );
	$attr['sizes']         = '240px';
	return $attr;
}
add_filter( 'get_custom_logo_image_attributes', 'moc_child_custom_logo_attributes' );

/**
 * Enqueue the child theme stylesheet after Storefront's styles; drop what the design replaces:
 * Google Fonts (fonts are self-hosted), the Storefront Customizer colour CSS and the handheld
 * navigation script (the header uses <details> menus that need no JavaScript).
 *
 * @return void
 */
function moc_child_enqueue_assets() {
	$deps = array( 'storefront-style' );
	if ( wp_style_is( 'storefront-woocommerce-style', 'registered' ) ) {
		$deps[] = 'storefront-woocommerce-style';
	}
	$main   = moc_child_stylesheet( 'main' );
	$inline = moc_child_main_css_inline( $main );
	if ( '' !== $inline ) {
		// Same place in the cascade (after Storefront + WooCommerce styles), printed as <style> (T25).
		wp_register_style( 'moc-child-main', false, $deps, $main['ver'] );
		wp_enqueue_style( 'moc-child-main' );
		wp_add_inline_style( 'moc-child-main', $inline );
	} else {
		wp_enqueue_style( 'moc-child-main', $main['url'], $deps, $main['ver'] );
	}

	// style.css only carries the theme header (no rules): one render-blocking request less (T25).
	wp_dequeue_style( 'storefront-child-style' );

	wp_dequeue_style( 'storefront-fonts' );
	wp_deregister_style( 'storefront-fonts' );
	wp_dequeue_script( 'storefront-navigation' );
}
add_action( 'wp_enqueue_scripts', 'moc_child_enqueue_assets', 40 );

/**
 * URL and version of a theme stylesheet: the minified copy (assets/css/<name>.min.css, built by
 * tools/minify-css.mjs, T25) when it exists, is at least as new as the source and SCRIPT_DEBUG is
 * off; otherwise the readable source file.
 *
 * @param string $name File name without extension, e.g. 'main'.
 * @return array{url:string,ver:string}
 */
function moc_child_stylesheet( $name ) {
	$dir  = get_stylesheet_directory() . '/assets/css/';
	$file = $name . '.css';
	$src  = $dir . $file;
	$min  = $dir . $name . '.min.css';

	$use_min = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG )
		&& file_exists( $min )
		&& ( ! file_exists( $src ) || filemtime( $min ) >= filemtime( $src ) );
	if ( $use_min ) {
		$file = $name . '.min.css';
	}

	return array(
		'url'  => get_stylesheet_directory_uri() . '/assets/css/' . $file,
		'path' => $dir . $file,
		'ver'  => MOC_CHILD_VERSION . '.' . ( file_exists( $dir . $file ) ? (string) filemtime( $dir . $file ) : '0' ),
	);
}

/**
 * The minified theme CSS to print inline in <head>, or '' to link the file instead (T25).
 *
 * Inline is the default: the cached page is sent compressed by WP Super Cache, while the local PHP server
 * sends .css files uncompressed – on a phone connection that one render-blocking file cost about 2 s.
 * On a host that compresses and caches static files, `add_filter( 'moc_child_inline_main_css', '__return_false' )`
 * returns to the <link> (see README). Never inline the readable source (SCRIPT_DEBUG).
 *
 * @param array{url:string,path:string,ver:string} $main Result of moc_child_stylesheet( 'main' ).
 * @return string
 */
function moc_child_main_css_inline( $main ) {
	if ( ! str_ends_with( $main['path'], '.min.css' ) || ! is_readable( $main['path'] ) ) {
		return '';
	}
	/**
	 * Whether to print the theme CSS inline.
	 *
	 * @param bool $inline Default true.
	 */
	if ( ! apply_filters( 'moc_child_inline_main_css', true ) ) {
		return '';
	}
	// Local file inside this theme (not a URL), so WP_Filesystem / wp_remote_get() are not needed.
	$css = (string) file_get_contents( get_stylesheet_directory() . '/assets/css/' . basename( $main['path'] ) );
	// Relative font URLs are relative to assets/css/; inline they must be absolute.
	return str_replace( 'url(../fonts/', 'url(' . get_stylesheet_directory_uri() . '/assets/fonts/', $css );
}

/**
 * Remove Storefront parts the design replaces. Runs on `wp`, when Storefront's objects exist.
 *
 * @return void
 */
function moc_child_unhook_storefront() {
	global $storefront;

	// Customizer colour CSS (inline) – the palette comes from main.css.
	if ( isset( $storefront->customizer ) ) {
		remove_action( 'wp_enqueue_scripts', array( $storefront->customizer, 'add_customizer_css' ), 130 );
	}
	if ( isset( $storefront->woocommerce_customizer ) ) {
		remove_action( 'wp_enqueue_scripts', array( $storefront->woocommerce_customizer, 'add_customizer_css' ), 130 );
	}

	// No sidebar anywhere: full-width content (see moc_child_body_classes()).
	remove_action( 'storefront_sidebar', 'storefront_get_sidebar', 10 );

	// My account: notices go into the content column under the title (WooCommerce prints them there itself),
	// not in Storefront's box above the title (LAY-006, LAY-022).
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		remove_action( 'storefront_content_top', 'storefront_shop_messages', 15 );
	}

	// Breadcrumb: not on the front page or the 404 page.
	if ( is_front_page() || is_404() ) {
		remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	}
}
add_action( 'wp', 'moc_child_unhook_storefront' );

/**
 * Body classes: Storefront's full-width layout, and a marker for the compact checkout header.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function moc_child_body_classes( $classes ) {
	$classes   = array_diff( $classes, array( 'left-sidebar', 'right-sidebar' ) );
	$classes[] = 'storefront-full-width-content';
	if ( moc_child_is_compact_checkout() ) {
		$classes[] = 'moc-compact-checkout';
	}
	$page_post = get_post();
	if ( is_page() && $page_post instanceof WP_Post && ( has_shortcode( $page_post->post_content, 'moc_contact_form' ) || has_block( 'moc/contact-form', $page_post ) ) ) {
		$classes[] = 'moc-contact-page';
	}
	return array_values( $classes );
}
add_filter( 'body_class', 'moc_child_body_classes', 20 );

/**
 * Preload the two latin font files used above the fold, and the SVG favicon when no Site Icon is set.
 *
 * @return void
 */
function moc_child_head_links() {
	$fonts = get_stylesheet_directory_uri() . '/assets/fonts/';
	foreach ( array( 'playfair-display-400-800-latin.woff2', 'be-vietnam-pro-400-latin.woff2' ) as $file ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $fonts . $file ) );
	}
	if ( ! has_site_icon() ) {
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_stylesheet_directory_uri() . '/assets/img/favicon.svg' ) );
	}
}
add_action( 'wp_head', 'moc_child_head_links', 2 );

/**
 * Icon sprite right after <body>.
 *
 * @return void
 */
function moc_child_print_sprite() {
	get_template_part( 'template-parts/icons' );
}
add_action( 'wp_body_open', 'moc_child_print_sprite', 1 );

/**
 * Nine products per page, three rows of three on desktop (CR-01.7: 13 products = 9 + 4 on page 2).
 *
 * @return int
 */
function moc_child_products_per_page() {
	return 9;
}
add_filter( 'loop_shop_per_page', 'moc_child_products_per_page', 30 );

/**
 * Header cart link is refreshed by WooCommerce's add-to-cart AJAX response (fragments).
 *
 * @param array $fragments Selector => HTML.
 * @return array
 */
function moc_child_cart_fragment( $fragments ) {
	$fragments['a.moc-cart-link'] = moc_child_cart_link();
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'moc_child_cart_fragment' );
