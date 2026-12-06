<?php
/**
 * Block patterns of the home page sections (QC-BACKEND BE-MOC-01, 02, 05), category "Mộc Roastery".
 *
 * The home page (Pages › Home) is made of these patterns; front-page.php only prints the page content.
 * Each pattern is core blocks whose `className` is the class the theme already styles (hero, section,
 * split, quote, band…); moc-child/inc/blocks.php prints them with the theme's markup. Dynamic parts stay
 * shortcodes: [moc_best_sellers], [moc_newsletter_form], [moc_free_shipping_threshold].
 *
 * The pattern files (patterns/*.php) are loaded only when a pattern is needed (editor inserter, seed), through
 * the registry's `filePath` – the image lookups in them never run on a normal page view.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the pattern category and the patterns.
 *
 * @return void
 */
function moc_core_register_patterns() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}
	register_block_pattern_category(
		'moc-roastery',
		array(
			'label'       => __( 'Mộc Roastery', 'moc' ),
			'description' => __( 'Sections of the Mộc Roastery home page, ready to reuse on any page.', 'moc' ),
		)
	);

	$patterns = array(
		'home-hero'       => array(
			__( 'Home hero (heading, buttons, facts, photo)', 'moc' ),
			__( 'Two-column hero with the page H1 – use it once per page, at the top. The photo is the largest image of the page and loads first.', 'moc' ),
		),
		'best-sellers'    => array(
			__( 'Best sellers', 'moc' ),
			__( 'Section heading, a link to the shop and the four best-selling products ([moc_best_sellers]).', 'moc' ),
		),
		'story'           => array(
			__( 'How we roast (photo and text)', 'moc' ),
			__( 'Photo beside a heading, two paragraphs and a button.', 'moc' ),
		),
		'testimonials'    => array(
			__( 'Customer quotes', 'moc' ),
			__( 'Three customer quotes (Quote blocks: text and citation).', 'moc' ),
		),
		'newsletter-band' => array(
			__( 'Newsletter band', 'moc' ),
			__( 'Dark photo band with a heading and the newsletter sign-up form ([moc_newsletter_form]).', 'moc' ),
		),
	);
	foreach ( $patterns as $slug => $text ) {
		register_block_pattern(
			'moc/' . $slug,
			array(
				'title'       => $text[0],
				'description' => $text[1],
				'categories'  => array( 'moc-roastery' ),
				'keywords'    => array( 'moc', 'home', 'coffee' ),
				'filePath'    => MOC_CORE_DIR . 'patterns/' . $slug . '.php',
			)
		);
	}
}
add_action( 'init', 'moc_core_register_patterns', 20 );

/**
 * Image of the seeded media library for a pattern: ID, URL of a size and alt text.
 *
 * @param string $name Seed image name, e.g. "hero-pour-over" (attachment meta `moc_seed_key` = img-<name>).
 * @param string $size Image size.
 * @return array{id: int, url: string, alt: string}
 */
function moc_core_pattern_image( $name, $size = 'large' ) {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => 'moc_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only when a pattern is loaded (editor, seed).
			'meta_value'     => 'img-' . $name, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);
	$id  = $ids ? (int) $ids[0] : 0;
	return array(
		'id'  => $id,
		'url' => $id ? (string) wp_get_attachment_image_url( $id, $size ) : '',
		'alt' => $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '',
	);
}

/**
 * Block markup of a core/image block (or '' when the image is missing).
 *
 * @param array  $image     moc_core_pattern_image() result.
 * @param string $size      Size slug.
 * @param string $css_class Class names.
 * @return string
 */
function moc_core_pattern_image_block( $image, $size, $css_class ) {
	if ( empty( $image['id'] ) ) {
		return '';
	}
	$attrs = array(
		'id'              => (int) $image['id'],
		'sizeSlug'        => $size,
		'linkDestination' => 'none',
		'className'       => $css_class,
	);
	return '<!-- wp:image ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES ) . " -->\n"
		. '<figure class="wp-block-image size-' . esc_attr( $size ) . ' ' . esc_attr( $css_class ) . '"><img src="' . esc_url( $image['url'] ) . '" alt="' . esc_attr( $image['alt'] ) . '" class="wp-image-' . (int) $image['id'] . '"/></figure>'
		. "\n<!-- /wp:image -->";
}
