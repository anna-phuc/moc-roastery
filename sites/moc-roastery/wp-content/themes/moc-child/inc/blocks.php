<?php
/**
 * NOT LOADED since moc-child 0.10.0 (kept for reference, not deleted): the home page is now made of the
 * moc-core blocks (moc-core/blocks, QC-BACKEND BE-MOC-11, minor-fix brief A5), which print the theme markup
 * themselves. functions.php no longer requires this file; the patterns it served are in
 * moc-core/patterns-archived/.
 *
 * Front-end markup of the home page block patterns (moc-core/patterns, QC-BACKEND BE-MOC-01/02/05).
 *
 * The patterns are core blocks whose `className` is a class this theme already styles. Core adds wrappers
 * and layout classes that a classic theme does not expect (`wp-block-group__inner-container`, `is-layout-flow`
 * with 24 px block gaps, `wp-block-button` wrappers, `<blockquote class="wp-block-quote">`, `<figure>` around a
 * background image). The filters below print those blocks with the theme's own markup instead, so the same CSS
 * applies to the home page and to any page a pattern is inserted into. Each filter only acts on blocks that
 * carry one of the theme classes; every other block keeps the core markup.
 *
 * - core/group with a class: no inner container / layout classes; a <section> is named by its first heading
 *   (aria-labelledby) – a region landmark, as before.
 * - core/buttons "btn-row" → <div class="btn-row">; "moc-buttons-inline" → the buttons only.
 * - core/button "btn--primary" / "btn--secondary" → <a class="btn btn--…">; "moc-has-arrow" adds the arrow icon.
 * - core/paragraph "link-arrow" holding one link → <a class="link-arrow"> with the arrow icon;
 *   core/paragraph "eyebrow" → <span class="eyebrow"> (no `p + h2` margin from Storefront).
 * - core/list "hero__facts" → flame / truck / leaf icons before the items.
 * - core/quote "quote" → <figure class="quote"> with the quote mark, <blockquote> and <figcaption>.
 * - core/image "hero__media" (LCP: eager, fetchpriority=high), "split__img" (lazy), "moc-parallax__bg"
 *   (lazy, decorative, no <figure>) → the image printed by wp_get_attachment_image() with the theme's sizes.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class names of a block (`className` attribute) as a list.
 *
 * @param array $block Parsed block.
 * @return string[]
 */
function moc_child_block_classes( $block ) {
	$class = isset( $block['attrs']['className'] ) && is_string( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	return array_values( array_filter( preg_split( '/\s+/', trim( $class ) ) ) );
}

/**
 * Inner HTML of the first element of $html (between its opening tag and the last closing tag of $tag).
 *
 * @param string $html HTML that starts with an element.
 * @param string $tag  Tag name of that element.
 * @return string|null Null when the markup is not as expected.
 */
function moc_child_block_inner( $html, $tag ) {
	if ( ! preg_match( '#^\s*<' . preg_quote( $tag, '#' ) . '\b[^>]*>(.*)</' . preg_quote( $tag, '#' ) . '>\s*$#is', $html, $m ) ) {
		return null;
	}
	return $m[1];
}

/**
 * Group: theme markup for groups that carry a class.
 *
 * @param string $html  Block HTML.
 * @param array  $block Parsed block.
 * @return string
 */
function moc_child_render_group( $html, $block ) {
	$classes = moc_child_block_classes( $block );
	if ( ! $classes || ! is_string( $html ) || is_admin() ) {
		return $html;
	}
	$tag   = isset( $block['attrs']['tagName'] ) && in_array( $block['attrs']['tagName'], array( 'div', 'section', 'aside', 'header', 'footer', 'main', 'article' ), true ) ? $block['attrs']['tagName'] : 'div';
	$inner = moc_child_block_inner( $html, $tag );
	if ( null === $inner ) {
		return $html;
	}
	// Inner container added by wp_restore_group_inner_container() for classic themes.
	$wrapped = moc_child_block_inner( $inner, 'div' );
	if ( null !== $wrapped && preg_match( '#^\s*<div class="wp-block-group__inner-container[^"]*">#', $inner ) ) {
		$inner = $wrapped;
	}

	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag() ) {
		return $html;
	}
	$keep = array();
	foreach ( preg_split( '/\s+/', trim( (string) $tags->get_attribute( 'class' ) ) ) as $name ) {
		if ( '' !== $name && 'wp-block-group' !== $name && ! preg_match( '/^(is-layout-|wp-block-group-is-layout-|wp-container-)/', $name ) ) {
			$keep[] = $name;
		}
	}
	$attrs = array( 'class' => implode( ' ', $keep ) );
	foreach ( array( 'id', 'style', 'aria-label', 'aria-labelledby' ) as $name ) {
		$value = $tags->get_attribute( $name );
		if ( is_string( $value ) && '' !== $value ) {
			$attrs[ $name ] = $value;
		}
	}
	if ( 'section' === $tag && ! isset( $attrs['aria-label'] ) && ! isset( $attrs['aria-labelledby'] ) && preg_match( '#<h[1-6]\b[^>]*\sid="([^"]+)"#i', $inner, $heading ) ) {
		$attrs['aria-labelledby'] = html_entity_decode( $heading[1], ENT_QUOTES, 'UTF-8' );
	}

	$open = '<' . $tag;
	foreach ( $attrs as $name => $value ) {
		$open .= ' ' . $name . '="' . esc_attr( $value ) . '"';
	}
	return $open . '>' . $inner . '</' . $tag . '>';
}
add_filter( 'render_block_core/group', 'moc_child_render_group', 20, 2 );

/**
 * Buttons: "btn-row" → <div class="btn-row">, "moc-buttons-inline" → no wrapper.
 *
 * @param string $html  Block HTML.
 * @param array  $block Parsed block.
 * @return string
 */
function moc_child_render_buttons( $html, $block ) {
	$classes = moc_child_block_classes( $block );
	$row     = in_array( 'btn-row', $classes, true );
	if ( ! is_string( $html ) || is_admin() || ( ! $row && ! in_array( 'moc-buttons-inline', $classes, true ) ) ) {
		return $html;
	}
	$inner = moc_child_block_inner( $html, 'div' );
	if ( null === $inner ) {
		return $html;
	}
	$extra = array_diff( $classes, array( 'btn-row', 'moc-buttons-inline' ) );
	return $row ? '<div class="' . esc_attr( implode( ' ', array_merge( array( 'btn-row' ), $extra ) ) ) . '">' . $inner . '</div>' : $inner;
}
add_filter( 'render_block_core/buttons', 'moc_child_render_buttons', 10, 2 );

/**
 * Link text and attributes of the only link in $html.
 *
 * @param string $html HTML.
 * @return array{text: string, attrs: array<string, string>}|null
 */
function moc_child_block_link( $html ) {
	if ( 1 !== preg_match_all( '#<a\b[^>]*>(.*?)</a>#is', $html, $all ) ) {
		return null;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( 'a' ) ) {
		return null;
	}
	$attrs = array();
	foreach ( array( 'href', 'target', 'rel', 'aria-label' ) as $name ) {
		$value = $tags->get_attribute( $name );
		if ( is_string( $value ) && '' !== $value ) {
			$attrs[ $name ] = $value;
		}
	}
	if ( empty( $attrs['href'] ) ) {
		return null;
	}
	return array(
		'text'  => trim( $all[1][0] ),
		'attrs' => $attrs,
	);
}

/**
 * Print a link from moc_child_block_link() data.
 *
 * @param string[] $classes Classes.
 * @param array    $link    Link data.
 * @param bool     $arrow   Append the arrow icon.
 * @return string
 */
function moc_child_block_link_html( $classes, $link, $arrow ) {
	$out = '<a class="' . esc_attr( implode( ' ', $classes ) ) . '"';
	foreach ( $link['attrs'] as $name => $value ) {
		$out .= ' ' . $name . '="' . ( 'href' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
	}
	// Link text: rich text saved by the block editor (already filtered by KSES when saved).
	return $out . '>' . $link['text'] . ( $arrow ? ' ' . moc_child_icon( 'arrow-right', 'icon--sm' ) : '' ) . '</a>';
}

/**
 * Button "btn--primary" / "btn--secondary" → <a class="btn btn--…">.
 *
 * @param string $html  Block HTML.
 * @param array  $block Parsed block.
 * @return string
 */
function moc_child_render_button( $html, $block ) {
	$classes = moc_child_block_classes( $block );
	if ( ! is_string( $html ) || is_admin() || ! array_intersect( $classes, array( 'btn--primary', 'btn--secondary' ) ) ) {
		return $html;
	}
	$link = moc_child_block_link( $html );
	if ( null === $link ) {
		return $html;
	}
	$arrow = in_array( 'moc-has-arrow', $classes, true );
	return moc_child_block_link_html( array_merge( array( 'btn' ), array_diff( $classes, array( 'moc-has-arrow' ) ) ), $link, $arrow );
}
add_filter( 'render_block_core/button', 'moc_child_render_button', 10, 2 );

/**
 * Paragraph "link-arrow" that holds one link → <a class="link-arrow"> + arrow icon.
 *
 * @param string $html  Block HTML.
 * @param array  $block Parsed block.
 * @return string
 */
function moc_child_render_link_arrow( $html, $block ) {
	$classes = moc_child_block_classes( $block );
	if ( ! is_string( $html ) || is_admin() ) {
		return $html;
	}
	if ( in_array( 'eyebrow', $classes, true ) ) {
		// Eyebrow label above a heading: a <span> as before, so Storefront's `p + h2` top margin does not apply.
		$inner = moc_child_block_inner( $html, 'p' );
		return null === $inner ? $html : '<span class="' . esc_attr( implode( ' ', $classes ) ) . '">' . trim( $inner ) . '</span>';
	}
	if ( ! in_array( 'link-arrow', $classes, true ) ) {
		return $html;
	}
	$inner = moc_child_block_inner( $html, 'p' );
	if ( null === $inner || ! preg_match( '#^\s*<a\b[^>]*>.*</a>\s*$#is', $inner ) ) {
		return $html;
	}
	$link = moc_child_block_link( $inner );
	return null === $link ? $html : moc_child_block_link_html( $classes, $link, true );
}
add_filter( 'render_block_core/paragraph', 'moc_child_render_link_arrow', 10, 2 );

/**
 * List "hero__facts": an icon before each item (in order: flame, truck, leaf, then again).
 *
 * @param string $html  Block HTML.
 * @param array  $block Parsed block.
 * @return string
 */
function moc_child_render_facts( $html, $block ) {
	if ( ! is_string( $html ) || is_admin() || ! in_array( 'hero__facts', moc_child_block_classes( $block ), true ) ) {
		return $html;
	}
	/**
	 * Filter the icons of the hero facts list (sprite names, used in order).
	 *
	 * @param string[] $icons Icon names.
	 */
	$icons = array_values( (array) apply_filters( 'moc_child_fact_icons', array( 'flame', 'truck', 'leaf' ) ) );
	if ( ! $icons ) {
		return $html;
	}
	$i    = 0;
	$html = preg_replace( '#^(\s*<ul\b[^>]*class=")wp-block-list #', '$1', $html );
	return (string) preg_replace_callback(
		'#<li\b[^>]*>#i',
		static function ( $m ) use ( &$i, $icons ) {
			$icon = (string) $icons[ $i % count( $icons ) ];
			++$i;
			return $m[0] . moc_child_icon( $icon, 'icon--sm' );
		},
		(string) $html
	);
}
add_filter( 'render_block_core/list', 'moc_child_render_facts', 10, 2 );

/**
 * Quote "quote" → <figure class="quote"><span class="mark">“</span><blockquote>…</blockquote><figcaption>…</figcaption></figure>.
 *
 * @param string $html  Block HTML.
 * @param array  $block Parsed block.
 * @return string
 */
function moc_child_render_quote( $html, $block ) {
	$classes = moc_child_block_classes( $block );
	if ( ! is_string( $html ) || is_admin() || ! in_array( 'quote', $classes, true ) ) {
		return $html;
	}
	$inner = moc_child_block_inner( $html, 'blockquote' );
	if ( null === $inner ) {
		return $html;
	}
	$cite = '';
	if ( preg_match( '#<cite\b[^>]*>(.*?)</cite>#is', $inner, $m ) ) {
		$cite  = trim( $m[1] );
		$inner = str_replace( $m[0], '', $inner );
	}
	$out  = '<figure class="' . esc_attr( implode( ' ', $classes ) ) . '">';
	$out .= '<span class="mark" aria-hidden="true">&ldquo;</span>';
	$out .= '<blockquote>' . trim( $inner ) . '</blockquote>';
	if ( '' !== $cite ) {
		$out .= '<figcaption>' . $cite . '</figcaption>';
	}
	return $out . '</figure>';
}
add_filter( 'render_block_core/quote', 'moc_child_render_quote', 10, 2 );

/**
 * Image blocks of the home sections, printed with the theme's image attributes.
 *
 * @param string $html  Block HTML.
 * @param array  $block Parsed block.
 * @return string
 */
function moc_child_render_image( $html, $block ) {
	$classes = moc_child_block_classes( $block );
	$id      = isset( $block['attrs']['id'] ) ? (int) $block['attrs']['id'] : 0;
	if ( ! is_string( $html ) || is_admin() || ! $id || ! wp_attachment_is_image( $id ) ) {
		return $html;
	}
	$size = isset( $block['attrs']['sizeSlug'] ) && is_string( $block['attrs']['sizeSlug'] ) ? $block['attrs']['sizeSlug'] : 'large';
	$alt  = '';
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag( 'img' ) ) {
		$alt = (string) $tags->get_attribute( 'alt' );
	}

	if ( in_array( 'hero__media', $classes, true ) ) {
		// LCP image: never lazy, fetched first (cross-site requirement; same attributes as before the patterns).
		$img = wp_get_attachment_image(
			$id,
			$size,
			false,
			array(
				'class'         => 'hero__img hero',
				'alt'           => $alt,
				'loading'       => false,
				'fetchpriority' => 'high',
				'decoding'      => 'async',
				'sizes'         => '(min-width: 1024px) 50vw, 100vw',
			)
		);
		return '<figure class="' . esc_attr( implode( ' ', $classes ) ) . '">' . $img . '</figure>';
	}
	if ( in_array( 'split__img', $classes, true ) ) {
		$img = wp_get_attachment_image(
			$id,
			$size,
			false,
			array(
				'alt'     => $alt,
				'loading' => 'lazy',
				'sizes'   => '(min-width: 1024px) 560px, 100vw',
			)
		);
		return '<figure class="' . esc_attr( implode( ' ', $classes ) ) . '">' . $img . '</figure>';
	}
	if ( in_array( 'moc-parallax__bg', $classes, true ) ) {
		// Decorative background of a photo band: no figure, empty alt.
		return wp_get_attachment_image(
			$id,
			$size,
			false,
			array(
				'class'   => implode( ' ', $classes ),
				'alt'     => '',
				'loading' => 'lazy',
				'sizes'   => '100vw',
			)
		);
	}
	return $html;
}
add_filter( 'render_block_core/image', 'moc_child_render_image', 10, 2 );
