<?php
/**
 * Blocks of the site (QC-BACKEND BE-MOC-10, BE-MOC-11; minor-fix brief A5), block category "Mộc Roastery".
 *
 * Every block is registered from blocks/<name>/block.json (apiVersion 3) and rendered here in PHP (dynamic
 * blocks: `save` is null, or only the child blocks), so the front-end markup stays under the plugin's control and
 * is exactly the markup the theme's CSS was written for (the former home page template parts / patterns).
 *
 * Section blocks (text typed on the editor canvas, RichText):
 * - moc/hero           – eyebrow, heading (H1 by default), lead, two buttons, facts (child block moc/hero-fact),
 *                        photo (LCP image: "Load first" on by default → fetchpriority="high", never lazy).
 * - moc/best-sellers   – eyebrow, heading, arrow link + the product grid (count 1–12).
 * - moc/story          – photo, eyebrow, heading, lead, paragraph, button.
 * - moc/testimonials   – eyebrow, heading + customer quotes (child block moc/testimonial: quote, name, place).
 * - moc/newsletter     – photo band: eyebrow, heading, text + the newsletter form.
 * Dynamic parts (preview with ServerSideRender in the editor; the shortcodes stay for old content):
 * - moc/best-sellers-grid ([moc_best_sellers]), moc/newsletter-form ([moc_newsletter_form]),
 *   moc/contact-form ([moc_contact_form]), moc/free-shipping-bar ([moc_free_shipping_bar]),
 *   moc/child-pages ([moc_child_pages], list of the child pages of a page – Brew Guides, BE-MOC-10).
 *
 * Empty text fields print nothing (no empty tags). Heading IDs are unique on a page: the first block of a kind
 * keeps the historic ID (hero-h, best-h, story-h, quotes-h, nl-h), a second one gets a wp_unique_id() suffix.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block folder names (blocks/<name>/block.json).
 *
 * @return string[]
 */
function moc_core_block_names() {
	return array(
		'hero',
		'hero-fact',
		'best-sellers',
		'best-sellers-grid',
		'story',
		'testimonials',
		'testimonial',
		'newsletter',
		'newsletter-form',
		'contact-form',
		'free-shipping-bar',
		'child-pages',
	);
}

/**
 * Register the editor scripts and the blocks.
 *
 * @return void
 */
function moc_core_register_blocks() {
	$deps = array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-data', 'wp-core-data', 'wp-server-side-render' );
	$dir  = MOC_CORE_DIR . 'blocks/';

	wp_register_script( 'moc-blocks-shared', plugins_url( 'blocks/shared.js', MOC_CORE_FILE ), $deps, MOC_CORE_VERSION . '.' . (string) filemtime( $dir . 'shared.js' ), false );
	wp_set_script_translations( 'moc-blocks-shared', 'moc', MOC_CORE_DIR . 'languages' );

	foreach ( moc_core_block_names() as $name ) {
		$handle = 'moc-block-' . $name;
		$file   = $dir . $name . '/index.js';
		wp_register_script( $handle, plugins_url( 'blocks/' . $name . '/index.js', MOC_CORE_FILE ), array_merge( array( 'moc-blocks-shared' ), $deps ), MOC_CORE_VERSION . '.' . (string) filemtime( $file ), false );
		wp_set_script_translations( $handle, 'moc', MOC_CORE_DIR . 'languages' );
		register_block_type(
			$dir . $name,
			array( 'render_callback' => 'moc_core_render_block_' . str_replace( '-', '_', $name ) )
		);
	}
}
add_action( 'init', 'moc_core_register_blocks' );

/**
 * Block category "Mộc Roastery", first in the inserter.
 *
 * @param array $categories Categories.
 * @return array
 */
function moc_core_block_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'moc-roastery',
			'title' => __( 'Mộc Roastery', 'moc' ),
			'icon'  => null,
		)
	);
	return $categories;
}
add_filter( 'block_categories_all', 'moc_core_block_category' );

/**
 * Data for the editor scripts: the theme's icons (the front end uses the theme sprite with <use>; the editor
 * canvas has no sprite, so the symbols are drawn inline), links to the settings screens, a sample amount.
 *
 * @return void
 */
function moc_core_block_editor_data() {
	$threshold = function_exists( 'wc_price' ) ? moc_core_free_shipping_threshold() : 0.0;
	$shipping  = admin_url( 'admin.php?page=wc-settings&tab=shipping' );
	$zones     = function_exists( 'moc_core_free_shipping_zone_minimums' ) ? moc_core_free_shipping_zone_minimums() : array();
	if ( $zones ) {
		// The zone whose Free shipping minimum is the one shown shop-wide (the lowest).
		$amounts  = wp_list_pluck( $zones, 'amount' );
		$shipping = add_query_arg( 'zone_id', (int) array_search( min( $amounts ), $amounts, true ), $shipping );
	}
	$data = array(
		'icons'        => moc_core_block_icon_symbols(),
		'iconNames'    => moc_core_block_fact_icons(),
		'settingsUrl'  => admin_url( 'options-general.php?page=moc-settings' ),
		'shippingUrl'  => $shipping,
		'productsUrl'  => admin_url( 'edit.php?post_type=product' ),
		'threshold'    => $threshold > 0 ? moc_core_format_amount( $threshold ) : '',
		'sampleAway'   => $threshold > 0 ? moc_core_format_amount( round( $threshold * 0.4, 2 ) ) : '',
		// Default text of a new hero's second fact: the free shipping minimum as a value from Site settings.
		/* translators: %s: the free shipping minimum (inserted value, e.g. $50). */
		'factShipping' => sprintf( __( 'Free shipping on orders over %s', 'moc' ), moc_core_setting_token_html( 'free_shipping_threshold' ) ),
	);
	wp_add_inline_script( 'moc-blocks-shared', 'window.mocBlocksData = ' . wp_json_encode( $data ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'moc_core_block_editor_data' );

/**
 * Symbols of the theme's icon sprite (template-parts/icons.php of the active theme), name => viewBox + inner SVG.
 *
 * @return array<string, array{viewBox: string, body: string}>
 */
function moc_core_block_icon_symbols() {
	ob_start();
	get_template_part( 'template-parts/icons' );
	$sprite  = (string) ob_get_clean();
	$symbols = array();
	if ( preg_match_all( '#<symbol id="i-([a-z0-9-]+)" viewBox="([0-9 .]+)">(.*?)</symbol>#s', $sprite, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $symbol ) {
			$symbols[ $symbol[1] ] = array(
				'viewBox' => $symbol[2],
				'body'    => $symbol[3],
			);
		}
	}
	return $symbols;
}

/**
 * Icons offered for a hero fact (sprite names of the theme).
 *
 * @return string[]
 */
function moc_core_block_fact_icons() {
	return array( 'flame', 'truck', 'leaf', 'check', 'coffee', 'clock', 'droplet', 'map-pin', 'scale', 'timer', 'tag', 'thermometer', 'lock', 'mail' );
}

/*
 * ------------------------------------------------------------------------------------------------
 * Helpers.
 * ------------------------------------------------------------------------------------------------
 */

/**
 * Text typed in a RichText field: values from Site settings (tokens, setting-tokens.php) replaced by their current
 * value, old inline business shortcodes expanded ([moc_free_shipping_threshold]…, still supported), then
 * filtered by KSES (the inline formats of the editor: bold, italic, links).
 *
 * @param mixed $html Attribute value.
 * @return string Safe HTML ('' when empty).
 */
function moc_core_block_rich( $html ) {
	$html = is_string( $html ) ? $html : '';
	if ( function_exists( 'moc_core_render_setting_tokens' ) ) {
		$html = moc_core_render_setting_tokens( $html );
	}
	if ( function_exists( 'moc_core_expand_inline_shortcodes' ) ) {
		$html = moc_core_expand_inline_shortcodes( $html );
	}
	$html = trim( wp_kses_post( $html ) );
	return '' === trim( wp_strip_all_tags( $html ) ) ? '' : $html;
}

/**
 * String attribute.
 *
 * @param array  $attrs Attributes.
 * @param string $key   Key.
 * @return string
 */
function moc_core_block_attr( $attrs, $key ) {
	return isset( $attrs[ $key ] ) && is_scalar( $attrs[ $key ] ) ? trim( (string) $attrs[ $key ] ) : '';
}

/**
 * Unique heading ID on the page: the base itself the first time (the IDs the page always had), then base-N.
 *
 * @param string $base  ID base, e.g. "hero-h".
 * @param bool   $reset Forget the IDs given so far (start of a new post content).
 * @return string
 */
function moc_core_block_heading_id( $base, $reset = false ) {
	static $used = array();
	if ( $reset ) {
		$used = array();
		return '';
	}
	if ( ! isset( $used[ $base ] ) ) {
		$used[ $base ] = true;
		return $base;
	}
	return wp_unique_id( $base . '-' );
}

/**
 * Each post content starts with fresh heading IDs.
 *
 * @param string $content Content.
 * @return string
 */
function moc_core_block_heading_ids_reset( $content ) {
	moc_core_block_heading_id( '', true );
	return $content;
}
add_filter( 'the_content', 'moc_core_block_heading_ids_reset', 1 );

/**
 * Icon from the theme sprite.
 *
 * @param string $name Icon name (without "i-").
 * @return string
 */
function moc_core_block_icon( $name ) {
	return '<svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-' . esc_attr( $name ) . '"></use></svg>';
}

/**
 * Extra classes typed in Advanced › Additional CSS class(es).
 *
 * @param array $attrs Attributes.
 * @return string Leading space + classes, or ''.
 */
function moc_core_block_extra_class( $attrs ) {
	$classes = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', moc_core_block_attr( $attrs, 'className' ) ) ) );
	return $classes ? ' ' . implode( ' ', $classes ) : '';
}

/**
 * Link styled as a button or arrow link; '' when the text or the URL is empty.
 *
 * @param string $css_class Class names.
 * @param mixed  $text      Link text (RichText).
 * @param mixed  $url       URL.
 * @param bool   $arrow     Append the arrow icon.
 * @return string
 */
function moc_core_block_link( $css_class, $text, $url, $arrow = false ) {
	$text = moc_core_block_rich( $text );
	$url  = is_string( $url ) ? trim( $url ) : '';
	if ( '' === $text || '' === $url ) {
		return '';
	}
	return '<a class="' . esc_attr( $css_class ) . '" href="' . esc_url( $url ) . '">' . $text . ( $arrow ? ' ' . moc_core_block_icon( 'arrow-right' ) : '' ) . '</a>';
}

/**
 * Eyebrow + heading (+ optional paragraphs) of a section, each part only when it has text.
 *
 * @param array  $attrs   Attributes (eyebrow, heading).
 * @param string $id      Heading ID.
 * @param int    $level   Heading level.
 * @return string
 */
function moc_core_block_heading_html( $attrs, $id, $level = 2 ) {
	$out     = '';
	$eyebrow = moc_core_block_rich( isset( $attrs['eyebrow'] ) ? $attrs['eyebrow'] : '' );
	$heading = moc_core_block_rich( isset( $attrs['heading'] ) ? $attrs['heading'] : '' );
	if ( '' !== $eyebrow ) {
		$out .= '<span class="eyebrow">' . $eyebrow . "</span>\n\n\n";
	}
	if ( '' !== $heading ) {
		$out .= '<h' . $level . ' class="wp-block-heading" id="' . esc_attr( $id ) . '">' . $heading . '</h' . $level . ">\n";
	}
	return $out;
}

/**
 * Paragraph with a class; '' when empty.
 *
 * @param string $css_class Classes (besides wp-block-paragraph).
 * @param mixed  $text      RichText value.
 * @return string
 */
function moc_core_block_paragraph( $css_class, $text ) {
	$text = moc_core_block_rich( $text );
	if ( '' === $text ) {
		return '';
	}
	return '<p class="' . esc_attr( trim( $css_class . ' wp-block-paragraph' ) ) . '">' . $text . "</p>\n";
}

/**
 * Attachment ID of an image attribute (0 when it is not an image).
 *
 * @param array  $attrs Attributes.
 * @param string $key   Key.
 * @return int
 */
function moc_core_block_image_id( $attrs, $key = 'mediaId' ) {
	$id = isset( $attrs[ $key ] ) && is_numeric( $attrs[ $key ] ) ? (int) $attrs[ $key ] : 0;
	return $id > 0 && wp_attachment_is_image( $id ) ? $id : 0;
}

/**
 * Alt text: the block's own (edited in the block sidebar), else the Media Library's.
 *
 * @param array $attrs Attributes.
 * @param int   $id    Attachment ID.
 * @return string
 */
function moc_core_block_image_alt( $attrs, $id ) {
	$alt = moc_core_block_attr( $attrs, 'mediaAlt' );
	return '' !== $alt ? $alt : (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
}

/*
 * ------------------------------------------------------------------------------------------------
 * Section blocks.
 * ------------------------------------------------------------------------------------------------
 */

/**
 * Moc/hero.
 *
 * @param array  $attrs   Attributes.
 * @param string $content Facts (rendered moc/hero-fact blocks).
 * @return string
 */
function moc_core_render_block_hero( $attrs, $content = '' ) {
	$attrs = is_array( $attrs ) ? $attrs : array();
	$level = isset( $attrs['level'] ) && 2 === (int) $attrs['level'] ? 2 : 1;
	$id    = moc_core_block_heading_id( 'hero-h' );
	$head  = moc_core_block_heading_html( $attrs, $id, $level );

	$copy  = $head;
	$copy .= moc_core_block_paragraph( 'lead', isset( $attrs['lead'] ) ? $attrs['lead'] : '' );

	$buttons = array_filter(
		array(
			moc_core_block_link( 'btn btn--primary', isset( $attrs['primaryText'] ) ? $attrs['primaryText'] : '', isset( $attrs['primaryUrl'] ) ? $attrs['primaryUrl'] : '', true ),
			moc_core_block_link( 'btn btn--secondary', isset( $attrs['secondaryText'] ) ? $attrs['secondaryText'] : '', isset( $attrs['secondaryUrl'] ) ? $attrs['secondaryUrl'] : '' ),
		)
	);
	if ( $buttons ) {
		$copy .= "\n\n" . '<div class="btn-row">' . implode( "\n\n", $buttons ) . "</div>\n";
	}
	if ( '' !== trim( (string) $content ) ) {
		$copy .= "\n\n" . '<ul class="hero__facts">' . "\n" . trim( (string) $content ) . "\n</ul>\n";
	}

	$media  = '';
	$img_id = moc_core_block_image_id( $attrs );
	if ( $img_id ) {
		// LCP image ("Load first", on by default): never lazy, fetched first, same sizes as the old template.
		$first = ! isset( $attrs['priority'] ) || ! empty( $attrs['priority'] );
		$args  = array(
			'class'    => 'hero__img hero',
			'alt'      => moc_core_block_image_alt( $attrs, $img_id ),
			'loading'  => $first ? false : 'lazy',
			'decoding' => 'async',
			'sizes'    => '(min-width: 1024px) 50vw, 100vw',
		);
		if ( $first ) {
			$args = array_merge( array_slice( $args, 0, 3 ), array( 'fetchpriority' => 'high' ), array_slice( $args, 3 ) );
		}
		$media = "\n\n" . '<figure class="hero__media">' . wp_get_attachment_image( $img_id, 'full', false, $args ) . '</figure>';
	}

	return '<section class="hero' . esc_attr( moc_core_block_extra_class( $attrs ) ) . '"' . ( '' !== $head && false !== strpos( $head, '<h' ) ? ' aria-labelledby="' . esc_attr( $id ) . '"' : '' ) . '>'
		. '<div class="hero__grid"><div class="hero__copy">' . $copy . '</div>' . $media . '</div></section>';
}

/**
 * Moc/hero-fact – one line of the hero facts list.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function moc_core_render_block_hero_fact( $attrs ) {
	$attrs = is_array( $attrs ) ? $attrs : array();
	$text  = moc_core_block_rich( isset( $attrs['text'] ) ? $attrs['text'] : '' );
	if ( '' === $text ) {
		return '';
	}
	$icon = moc_core_block_attr( $attrs, 'icon' );
	$icon = in_array( $icon, moc_core_block_fact_icons(), true ) ? moc_core_block_icon( $icon ) : '';
	return '<li>' . $icon . $text . "</li>\n\n\n\n";
}

/**
 * Moc/best-sellers.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function moc_core_render_block_best_sellers( $attrs ) {
	$attrs = is_array( $attrs ) ? $attrs : array();
	$id    = moc_core_block_heading_id( 'best-h' );
	$title = moc_core_block_heading_html( $attrs, $id );
	$link  = moc_core_block_link( 'link-arrow', isset( $attrs['linkText'] ) ? $attrs['linkText'] : '', isset( $attrs['linkUrl'] ) ? $attrs['linkUrl'] : '', true );
	$head  = '';
	if ( '' !== $title || '' !== $link ) {
		$head = '<div class="section-head moc-reveal">' . ( '' !== $title ? '<div class="section-head__title">' . $title . '</div>' : '' ) . ( '' !== $link ? "\n\n" . $link : '' ) . "</div>\n\n";
	}
	$grid = moc_core_render_block_best_sellers_grid( $attrs );

	return '<section class="section home-best' . esc_attr( moc_core_block_extra_class( $attrs ) ) . '"' . ( false !== strpos( $title, '<h' ) ? ' aria-labelledby="' . esc_attr( $id ) . '"' : '' ) . '>'
		. '<div class="wrap">' . $head . $grid . "\n</div></section>";
}

/**
 * Moc/best-sellers-grid – the product cards only (also the editor preview of moc/best-sellers).
 *
 * @param array $attrs Attributes (count).
 * @return string
 */
function moc_core_render_block_best_sellers_grid( $attrs ) {
	$count = is_array( $attrs ) && isset( $attrs['count'] ) ? $attrs['count'] : 4;
	return moc_core_best_sellers_shortcode( array( 'limit' => moc_core_best_sellers_limit( $count ) ) );
}

/**
 * Moc/story – photo beside text.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function moc_core_render_block_story( $attrs ) {
	$attrs  = is_array( $attrs ) ? $attrs : array();
	$id     = moc_core_block_heading_id( 'story-h' );
	$title  = moc_core_block_heading_html( $attrs, $id );
	$figure = '';
	$img_id = moc_core_block_image_id( $attrs );
	if ( $img_id ) {
		$figure = '<figure class="split__img moc-reveal">' . wp_get_attachment_image(
			$img_id,
			'large',
			false,
			array(
				'alt'     => moc_core_block_image_alt( $attrs, $img_id ),
				'loading' => 'lazy',
				'sizes'   => '(min-width: 1024px) 560px, 100vw',
			)
		) . "</figure>\n";
	}
	$text  = $title;
	$text .= moc_core_block_paragraph( 'lead', isset( $attrs['lead'] ) ? $attrs['lead'] : '' );
	$text .= moc_core_block_paragraph( '', isset( $attrs['text'] ) ? $attrs['text'] : '' );
	$text .= moc_core_block_link( 'btn btn--secondary', isset( $attrs['buttonText'] ) ? $attrs['buttonText'] : '', isset( $attrs['buttonUrl'] ) ? $attrs['buttonUrl'] : '' );

	return '<section class="section section--alt' . esc_attr( moc_core_block_extra_class( $attrs ) ) . '"' . ( false !== strpos( $title, '<h' ) ? ' aria-labelledby="' . esc_attr( $id ) . '"' : '' ) . '>'
		. '<div class="wrap split">' . $figure . '<div class="moc-reveal moc-i-1">' . $text . '</div></div></section>';
}

/**
 * Moc/testimonials – heading + the quotes (child blocks, in their order).
 *
 * @param array         $attrs   Attributes.
 * @param string        $content Rendered children (not used: each quote needs its position).
 * @param WP_Block|null $block   Block instance.
 * @return string
 */
function moc_core_render_block_testimonials( $attrs, $content = '', $block = null ) {
	$attrs  = is_array( $attrs ) ? $attrs : array();
	$id     = moc_core_block_heading_id( 'quotes-h' );
	$title  = moc_core_block_heading_html( $attrs, $id );
	$quotes = '';
	$index  = 0;
	if ( $block instanceof WP_Block ) {
		foreach ( $block->inner_blocks as $inner ) {
			if ( 'moc/testimonial' !== $inner->name ) {
				continue;
			}
			$html = moc_core_testimonial_html( $inner->attributes, $index );
			if ( '' !== $html ) {
				$quotes .= "\n\t" . $html . "\n";
				++$index;
			}
		}
	}
	$head = '' !== $title ? '<div class="section-head moc-reveal"><div class="section-head__title">' . $title . "</div></div>\n\n" : '';

	return '<section class="section' . esc_attr( moc_core_block_extra_class( $attrs ) ) . '"' . ( false !== strpos( $title, '<h' ) ? ' aria-labelledby="' . esc_attr( $id ) . '"' : '' ) . '>'
		. '<div class="wrap">' . $head . ( '' !== $quotes ? '<div class="quotes">' . $quotes . '</div>' : '' ) . '</div></section>';
}

/**
 * One customer quote. Position 0, 1, 2 in a row of three staggers the reveal animation (moc-i-1, moc-i-2).
 *
 * @param array $attrs Attributes (quote, name, place).
 * @param int   $index Position in the list.
 * @return string
 */
function moc_core_testimonial_html( $attrs, $index = 0 ) {
	$attrs = is_array( $attrs ) ? $attrs : array();
	$quote = moc_core_block_rich( isset( $attrs['quote'] ) ? $attrs['quote'] : '' );
	if ( '' === $quote ) {
		return '';
	}
	$name    = moc_core_block_rich( isset( $attrs['name'] ) ? $attrs['name'] : '' );
	$place   = moc_core_block_rich( isset( $attrs['place'] ) ? $attrs['place'] : '' );
	$step    = (int) $index % 3;
	$caption = ( '' !== $name ? '<strong>' . $name . '</strong>' : '' ) . ( '' !== $name && '' !== $place ? ', ' : '' ) . $place;

	return '<figure class="quote moc-reveal' . ( $step ? ' moc-i-' . $step : '' ) . '"><span class="mark" aria-hidden="true">&ldquo;</span>'
		. '<blockquote><p class="wp-block-paragraph">' . $quote . '</p></blockquote>'
		. ( '' !== $caption ? '<figcaption>' . $caption . '</figcaption>' : '' ) . '</figure>';
}

/**
 * Moc/testimonial on its own (normally printed by moc/testimonials).
 *
 * @param array $attrs Attributes.
 * @return string
 */
function moc_core_render_block_testimonial( $attrs ) {
	return moc_core_testimonial_html( $attrs, 0 );
}

/**
 * Moc/newsletter – photo band with heading, text and the sign-up form.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function moc_core_render_block_newsletter( $attrs ) {
	$attrs  = is_array( $attrs ) ? $attrs : array();
	$id     = moc_core_block_heading_id( 'nl-h' );
	$title  = moc_core_block_heading_html( $attrs, $id );
	$anchor = preg_replace( '/[^A-Za-z0-9_-]/', '', moc_core_block_attr( $attrs, 'anchor' ) );
	$bg     = '';
	$img_id = moc_core_block_image_id( $attrs );
	if ( $img_id ) {
		// Decorative background behind a dark overlay: empty alt, lazy (below the fold).
		$bg = wp_get_attachment_image(
			$img_id,
			'large',
			false,
			array(
				'class'   => 'moc-parallax__bg',
				'alt'     => '',
				'loading' => 'lazy',
				'sizes'   => '100vw',
			)
		) . "\n";
	}
	$text = $title . ( '' !== $title ? "\n\n" : '' ) . moc_core_block_paragraph( '', isset( $attrs['text'] ) ? $attrs['text'] : '' );
	$form = ! isset( $attrs['showForm'] ) || ! empty( $attrs['showForm'] ) ? moc_core_newsletter_shortcode() : '';

	return '<section class="moc-parallax band' . esc_attr( moc_core_block_extra_class( $attrs ) ) . '"' . ( '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . ( false !== strpos( $title, '<h' ) ? ' aria-labelledby="' . esc_attr( $id ) . '"' : '' ) . '>'
		. $bg . '<div class="wrap band__inner">'
		. ( '' !== trim( $text ) ? '<div class="moc-reveal">' . $text . '</div>' : '' )
		. ( '' !== $form ? "\n\n" . '<div class="moc-reveal moc-i-1">' . $form . "\n</div>" : '' )
		. '</div></section>';
}

/*
 * ------------------------------------------------------------------------------------------------
 * Forms and dynamic parts.
 * ------------------------------------------------------------------------------------------------
 */

/**
 * Moc/newsletter-form – the sign-up form ([moc_newsletter_form]).
 *
 * @return string
 */
function moc_core_render_block_newsletter_form() {
	return moc_core_newsletter_shortcode();
}

/**
 * Moc/contact-form – the contact form ([moc_contact_form]); topics and messages: Settings › Mộc Roastery.
 *
 * @return string
 */
function moc_core_render_block_contact_form() {
	return moc_core_contact_shortcode();
}

/**
 * Moc/free-shipping-bar – the cart progress bar ([moc_free_shipping_bar]; empty while the cart is empty).
 *
 * @return string
 */
function moc_core_render_block_free_shipping_bar() {
	return moc_core_shortcode_free_shipping_bar();
}

/**
 * Moc/child-pages – list of the child pages of a page (BE-MOC-10).
 *
 * @param array $attrs Attributes (parentId: 0 = the current page; showSummary).
 * @return string
 */
function moc_core_render_block_child_pages( $attrs ) {
	$attrs  = is_array( $attrs ) ? $attrs : array();
	$parent = isset( $attrs['parentId'] ) && is_numeric( $attrs['parentId'] ) ? (int) $attrs['parentId'] : 0;
	return moc_core_child_pages_html( $parent, ! isset( $attrs['showSummary'] ) || ! empty( $attrs['showSummary'] ) );
}

/**
 * Child pages as a list: "Title – summary" (summary = the page excerpt, Pages › Edit › Excerpt).
 *
 * @param int  $parent_id Parent page ID; 0 = the current page.
 * @param bool $summary   Print the excerpt after the link.
 * @return string '' when there are no published child pages.
 */
function moc_core_child_pages_html( $parent_id, $summary = true ) {
	$parent_id = $parent_id > 0 ? $parent_id : (int) get_the_ID();
	if ( $parent_id <= 0 ) {
		return '';
	}
	$pages = get_pages(
		array(
			'parent'       => $parent_id,
			'hierarchical' => false,
			'sort_column'  => 'menu_order,post_title',
			'post_status'  => 'publish',
		)
	);
	if ( ! $pages ) {
		return '';
	}
	$items = array();
	foreach ( $pages as $page ) {
		$excerpt = $summary ? trim( wp_strip_all_tags( (string) $page->post_excerpt ) ) : '';
		$items[] = '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a>'
			. ( '' !== $excerpt ? ' – ' . esc_html( $excerpt ) : '' ) . '</li>';
	}
	return '<ul class="wp-block-list">' . "\n" . implode( "\n\n\n\n", $items ) . "\n</ul>";
}

/**
 * [moc_child_pages parent="131" summary="1"] – same list as the block.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function moc_core_shortcode_child_pages( $atts ) {
	$atts = shortcode_atts(
		array(
			'parent'  => 0,
			'summary' => '1',
		),
		$atts,
		'moc_child_pages'
	);
	return moc_core_child_pages_html( absint( $atts['parent'] ), ! in_array( strtolower( (string) $atts['summary'] ), array( '0', 'no', 'false' ), true ) );
}
add_shortcode( 'moc_child_pages', 'moc_core_shortcode_child_pages' );

/**
 * Pages get an Excerpt box: the summary shown by moc/child-pages (Brew Guides) and the Shop lead (BE-MOC-15).
 *
 * @return void
 */
function moc_core_page_excerpts() {
	add_post_type_support( 'page', 'excerpt' );
}
add_action( 'init', 'moc_core_page_excerpts' );
