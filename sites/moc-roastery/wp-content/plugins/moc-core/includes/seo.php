<?php
/**
 * Hand-written SEO (T22, no SEO plugin): one meta description per view, canonical for shop and
 * taxonomy archives, Open Graph, robots rules, JSON-LD `Organization` and a leaner core sitemap.
 *
 * Already done elsewhere, not repeated here:
 * - <title>: theme support `title-tag` (Storefront); rel=canonical on singular views: WordPress core.
 * - JSON-LD `Product` and `BreadcrumbList`: WooCommerce. This file only adds `brand` to WooCommerce's
 *   Product data, so a product page keeps exactly one Product block.
 * - noindex on cart, checkout and my-account: WooCommerce (wc_page_noindex); kept and checked here too.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Longest meta description, in characters.
 */
const MOC_CORE_DESCRIPTION_LENGTH = 155;

/**
 * Plain text from HTML: no tags, shortcodes or entities, single spaces. Values from Site settings (tokens) and
 * the inline business shortcodes
 * ([moc_free_shipping_threshold], [moc_handling_time]…) are replaced by their value first, so a description
 * such as "free on orders of [moc_free_shipping_threshold] or more" follows the WooCommerce setting.
 *
 * @param string $html HTML or text.
 * @return string
 */
function moc_core_plain_text( $html ) {
	$html = function_exists( 'moc_core_render_setting_tokens' ) ? moc_core_render_setting_tokens( (string) $html ) : (string) $html;
	$html = function_exists( 'moc_core_expand_inline_shortcodes' ) ? moc_core_expand_inline_shortcodes( $html ) : $html;
	$text = wp_strip_all_tags( strip_shortcodes( $html ) );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Shorten text to at most $length characters on a word boundary, adding "…" when cut.
 *
 * @param string $text   Plain text.
 * @param int    $length Maximum length in characters.
 * @return string
 */
function moc_core_truncate( $text, $length = MOC_CORE_DESCRIPTION_LENGTH ) {
	$text = moc_core_plain_text( $text );
	if ( mb_strlen( $text ) <= $length ) {
		return $text;
	}

	$cut   = mb_substr( $text, 0, $length - 1 );
	$space = mb_strrpos( $cut, ' ' );
	if ( false !== $space && $space > $length / 2 ) {
		$cut = mb_substr( $cut, 0, $space );
	}

	return rtrim( $cut, " \t,.;:–-" ) . '…';
}

/**
 * Description of a post: the `moc_meta_description` meta, else the excerpt (product short
 * description), else the start of the content. Nothing for password-protected posts.
 *
 * @param WP_Post|null $post Post.
 * @return string Plain text (not shortened).
 */
function moc_core_post_description( $post ) {
	if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
		return '';
	}

	$meta = get_post_meta( $post->ID, 'moc_meta_description', true );
	if ( is_string( $meta ) && '' !== trim( $meta ) ) {
		return moc_core_plain_text( $meta );
	}

	$text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;

	return moc_core_plain_text( excerpt_remove_blocks( $text ) );
}

/**
 * Meta description of the current request (one for every view, never empty).
 *
 * @return string Plain text, at most 155 characters (escape on output).
 */
function moc_core_meta_description() {
	$site = get_bloginfo( 'name' );
	$text = '';

	if ( is_singular() ) {
		$text = moc_core_post_description( get_queried_object() );
	} elseif ( is_search() ) {
		/* translators: 1: search terms, 2: site name. */
		$text = sprintf( __( 'Search results for "%1$s" at %2$s.', 'moc' ), get_search_query( false ), $site );
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$text = moc_core_post_description( get_post( wc_get_page_id( 'shop' ) ) );
		if ( '' === $text ) {
			/* translators: 1: site name, 2: city of the roastery (Settings › Mộc Roastery), e.g. Da Lat. */
			$text = sprintf( __( 'Shop small-batch Vietnamese coffee beans, drip bags, brewing gear and gift combos from %1$s, roasted in %2$s.', 'moc' ), $site, moc_core_setting( 'city' ) );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$text = moc_core_plain_text( $term->description );
			if ( '' === $text ) {
				/* translators: 1: term name, e.g. "Light", 2: site name, 3: handling time, e.g. "48 hours", 4: city of the roastery, e.g. Da Lat. */
				$text = sprintf( __( '%1$s – coffee and brewing gear from %2$s, roasted in small batches in %4$s and shipped within %3$s.', 'moc' ), moc_core_term_label( $term ), $site, moc_core_handling_time(), moc_core_setting( 'city' ) );
			}
		}
	} elseif ( is_404() ) {
		/* translators: %s: site name. */
		$text = sprintf( __( 'This page could not be found at %s. Search the shop or go back to the home page.', 'moc' ), $site );
	} elseif ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User ) {
			/* translators: 1: author name, 2: site name. */
			$text = sprintf( __( 'Posts by %1$s at %2$s.', 'moc' ), $author->display_name, $site );
		}
	}

	if ( '' === $text ) {
		$text = get_bloginfo( 'description' );
	}

	/**
	 * Filter the meta description (plain text) before it is shortened.
	 *
	 * @param string $text Description.
	 */
	$text = (string) apply_filters( 'moc_core_meta_description', $text );

	// A description typed in the SEO box (seo-fields.php) may use its full 160 characters.
	$typed = function_exists( 'moc_core_seo_view_field' ) && '' !== moc_core_seo_view_field( 'moc_meta_description' );

	return moc_core_truncate( $text, $typed ? MOC_CORE_SEO_DESCRIPTION_MAX : MOC_CORE_DESCRIPTION_LENGTH );
}

/**
 * Readable name of a term for descriptions: "Light roast" for attribute terms, else the term name.
 *
 * @param WP_Term $term Term.
 * @return string
 */
function moc_core_term_label( $term ) {
	if ( 0 === strpos( $term->taxonomy, 'pa_' ) && function_exists( 'wc_attribute_label' ) ) {
		/* translators: 1: term name, e.g. "Light", 2: attribute name, e.g. "Roast". */
		return sprintf( _x( '%1$s %2$s', 'attribute archive: term then attribute', 'moc' ), $term->name, mb_strtolower( wc_attribute_label( $term->taxonomy ) ) );
	}
	return $term->name;
}

/**
 * Canonical URL of the current view: core's for singular views, built here for the shop and
 * taxonomy archives (filter and sort arguments dropped), empty for search results and 404 pages.
 *
 * @return string
 */
function moc_core_canonical_url() {
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}

	if ( is_search() ) {
		return '';
	}

	$url = '';
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$url = (string) get_permalink( wc_get_page_id( 'shop' ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		$url  = is_wp_error( $link ) ? '' : $link;
	} elseif ( is_author() ) {
		$url = get_author_posts_url( get_queried_object_id() );
	}

	$paged = (int) get_query_var( 'paged' );
	if ( $url && $paged > 1 ) {
		$url = get_option( 'permalink_structure' )
			? user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged, 'paged' )
			: add_query_arg( 'paged', $paged, $url );
	}

	return $url;
}

/**
 * Image data of an attachment.
 *
 * @param int $id Attachment ID.
 * @return array{url: string, width: int, height: int, alt: string}|array{} Empty when missing.
 */
function moc_core_image_data( $id ) {
	$src = $id ? wp_get_attachment_image_src( (int) $id, 'full' ) : false;
	if ( ! $src ) {
		return array();
	}

	return array(
		'url'    => $src[0],
		'width'  => (int) $src[1],
		'height' => (int) $src[2],
		'alt'    => moc_core_plain_text( (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) ),
	);
}

/**
 * Site image for views without their own: the home hero photo imported by the seed
 * (meta `moc_seed_key` = img-hero-pour-over). Looked up once per request.
 *
 * @return array{url: string, width: int, height: int, alt: string}|array{}
 */
function moc_core_default_image() {
	static $image = null;

	if ( null === $image ) {
		$ids   = get_posts(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'numberposts'            => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_key'               => 'moc_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one small lookup per request, only for the OG image.
				'meta_value'             => 'img-hero-pour-over', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
			)
		);
		$image = moc_core_image_data( $ids ? (int) $ids[0] : 0 );
	}

	return $image;
}

/**
 * Image of the current view: featured image of the post, thumbnail of a product category,
 * else the site image.
 *
 * @return array{url: string, width: int, height: int, alt: string}|array{}
 */
function moc_core_view_image() {
	$image = array();
	if ( is_singular() ) {
		$image = moc_core_image_data( (int) get_post_thumbnail_id( get_queried_object_id() ) );
	} elseif ( is_tax( 'product_cat' ) ) {
		$image = moc_core_image_data( (int) get_term_meta( get_queried_object_id(), 'thumbnail_id', true ) );
	}

	return $image ? $image : moc_core_default_image();
}

/**
 * Whether the current view carries a form result (`?moc_status=…` after Post/Redirect/Get).
 *
 * @return bool
 */
function moc_core_is_form_result() {
	return '' !== moc_core_get( 'moc_status' );
}

/**
 * Print the meta description, archive canonical and Open Graph / Twitter tags.
 *
 * @return void
 */
function moc_core_print_meta_tags() {
	$description = moc_core_meta_description();
	$canonical   = moc_core_canonical_url();
	$post        = is_singular() ? get_queried_object() : null;
	$product     = ( $post instanceof WP_Post && 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) ? wc_get_product( $post ) : null;
	$image       = moc_core_view_image();
	$tags        = array();

	printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );

	// Core prints rel=canonical for singular views only (rel_canonical()).
	if ( ! is_singular() && $canonical ) {
		printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canonical ) );
	}

	if ( is_front_page() ) {
		$title = get_bloginfo( 'name' );
	} elseif ( $post instanceof WP_Post ) {
		$title = get_the_title( $post );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$title = single_term_title( '', false );
	} elseif ( ! is_search() && function_exists( 'is_shop' ) && is_shop() ) {
		$title = get_the_title( wc_get_page_id( 'shop' ) );
	} else {
		$title = wp_get_document_title();
	}
	// SEO title typed in the SEO box (BE-MOC-06) wins.
	$seo_title = function_exists( 'moc_core_seo_view_field' ) ? moc_core_seo_view_field( 'moc_seo_title' ) : '';
	if ( '' !== $seo_title ) {
		$title = $seo_title;
	}

	$tags['og:locale']      = get_locale();
	$tags['og:type']        = $product ? 'product' : 'website';
	$tags['og:site_name']   = get_bloginfo( 'name' );
	$tags['og:title']       = moc_core_plain_text( $title );
	$tags['og:description'] = $description;
	if ( $canonical ) {
		$tags['og:url'] = $canonical;
	}
	if ( $image ) {
		$tags['og:image']        = $image['url'];
		$tags['og:image:width']  = (string) $image['width'];
		$tags['og:image:height'] = (string) $image['height'];
		if ( '' !== $image['alt'] ) {
			$tags['og:image:alt'] = $image['alt'];
		}
	}
	if ( $product instanceof WC_Product && '' !== (string) $product->get_price() ) {
		$tags['product:price:amount']   = wc_format_decimal( $product->get_price(), wc_get_price_decimals() );
		$tags['product:price:currency'] = get_woocommerce_currency();
	}

	foreach ( $tags as $property => $content ) {
		printf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $property ), esc_attr( $content ) );
	}
	printf( '<meta name="twitter:card" content="%s" />' . "\n", esc_attr( $image ? 'summary_large_image' : 'summary' ) );
}
add_action( 'wp_head', 'moc_core_print_meta_tags', 3 );

/**
 * Robots: search results, 404 pages, form result pages (`?moc_status=…`) and the private
 * WooCommerce pages (cart, checkout, my account) are not indexed; links are still followed.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function moc_core_robots( $robots ) {
	$private = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	if ( $private || is_search() || is_404() || moc_core_is_form_result() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}

	return $robots;
}
add_filter( 'wp_robots', 'moc_core_robots' );

/**
 * Brand on WooCommerce's Product JSON-LD (the only Product block on the page).
 *
 * @param array $markup Product structured data.
 * @return array
 */
function moc_core_product_brand( $markup ) {
	if ( is_array( $markup ) && empty( $markup['brand'] ) ) {
		$markup['brand'] = array(
			'@type' => 'Brand',
			'name'  => get_bloginfo( 'name' ),
		);
	}
	return $markup;
}
add_filter( 'woocommerce_structured_data_product', 'moc_core_product_brand' );

/**
 * Logo for the Organization JSON-LD: the Customizer logo, else the theme's raster logo
 * (assets/img/logo-email.png) when the active theme has one.
 *
 * @return string URL or empty.
 */
function moc_core_logo_url() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$src = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( $src ) {
			return $src;
		}
	}
	if ( file_exists( get_stylesheet_directory() . '/assets/img/logo-email.png' ) ) {
		return get_stylesheet_directory_uri() . '/assets/img/logo-email.png';
	}
	return '';
}

/**
 * JSON-LD `Organization` of the (fictional) roastery.
 *
 * @return array<string, mixed>
 */
function moc_core_organization_schema() {
	$data = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Organization',
		'@id'         => home_url( '/#organization' ),
		'name'        => get_bloginfo( 'name' ),
		'description' => get_bloginfo( 'description' ),
		'url'         => home_url( '/' ),
	);

	// Contact details: Settings › Mộc Roastery (BE-MOC-07), the same source as [moc_email] / [moc_address].
	$settings = moc_core_settings();
	if ( is_email( (string) $settings['email'] ) ) {
		$data['email'] = (string) $settings['email'];
	}
	$address = array_filter(
		array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => (string) $settings['street'],
			'addressLocality' => (string) $settings['city'],
			'addressCountry'  => (string) $settings['country'],
		),
		'strlen'
	);
	if ( count( $address ) > 1 ) {
		$data['address'] = $address;
	}

	$logo = moc_core_logo_url();
	if ( $logo ) {
		$data['logo'] = $logo;
	}

	/**
	 * Filter the Organization JSON-LD.
	 *
	 * @param array $data Schema data.
	 */
	return (array) apply_filters( 'moc_core_organization_schema', $data );
}

/**
 * Print JSON-LD `Organization` on the home, Our Story and Contact pages.
 *
 * @return void
 */
function moc_core_print_json_ld() {
	if ( ! is_front_page() && ! is_page( array( 'our-story', 'contact' ) ) ) {
		return;
	}

	// JSON_HEX_TAG turns < and > into < / >, so the data cannot close the script element.
	echo '<script type="application/ld+json">'
		. wp_json_encode( moc_core_organization_schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG.
		. "</script>\n";
}
add_action( 'wp_head', 'moc_core_print_json_ld', 20 );

/**
 * No users sitemap: the shop has no blog, so author archives add nothing.
 *
 * @param WP_Sitemaps_Provider $provider Provider instance.
 * @param string               $name     Provider name.
 * @return WP_Sitemaps_Provider|false
 */
function moc_core_sitemap_providers( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'moc_core_sitemap_providers', 10, 2 );

/**
 * Keep the noindex WooCommerce pages (cart, checkout, my account) out of the page sitemap.
 *
 * @param array  $args      WP_Query arguments.
 * @param string $post_type Post type.
 * @return array
 */
function moc_core_sitemap_query_args( $args, $post_type ) {
	if ( 'page' === $post_type && function_exists( 'wc_get_page_id' ) ) {
		$exclude = array_filter( array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount' ) ), static fn( $id ) => $id > 0 );

		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $exclude ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- three IDs, sitemap only.
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'moc_core_sitemap_query_args', 10, 2 );
