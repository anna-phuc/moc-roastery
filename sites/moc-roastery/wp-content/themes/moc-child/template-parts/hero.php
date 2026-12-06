<?php
/**
 * Home hero (cross-site requirement 4: balanced). Two equal columns ≥ 1024 px; the image cell
 * stretches to the height of the text block (image absolutely positioned, object-fit: cover).
 * Below 1024 px the image sits above the text at 4:3.
 *
 * NOT LOADED since moc-child 0.9.0 (QC-BACKEND BE-MOC-01): the home page is the content of Pages › Home, built
 * from the moc-core block patterns (moc-core/patterns/). Kept for reference only; safe to remove.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

$moc_child_hero_id = (int) get_post_thumbnail_id( (int) get_option( 'page_on_front' ) );
if ( ! $moc_child_hero_id ) {
	$moc_child_hero_id = moc_child_image_id( 'hero-pour-over' );
}
$moc_child_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$moc_child_story    = get_page_by_path( 'our-story' );
?>
<section class="hero" aria-labelledby="hero-h">
	<div class="hero__grid">
		<div class="hero__copy">
			<span class="eyebrow"><?php esc_html_e( 'Small-batch coffee from Da Lat', 'moc' ); ?></span>
			<h1 id="hero-h"><?php esc_html_e( 'Roasted slow. Poured with care.', 'moc' ); ?></h1>
			<p class="lead"><?php esc_html_e( 'Specialty beans bought straight from highland farms, roasted in small batches every week and shipped within two days of the roast.', 'moc' ); ?></p>
			<div class="btn-row">
				<a class="btn btn--primary" href="<?php echo esc_url( $moc_child_shop_url ); ?>"><?php esc_html_e( 'Shop now', 'moc' ); ?> <?php moc_child_the_icon( 'arrow-right', 'icon--sm' ); ?></a>
				<?php if ( $moc_child_story ) : ?>
					<a class="btn btn--secondary" href="<?php echo esc_url( get_permalink( $moc_child_story ) ); ?>"><?php esc_html_e( 'Read our story', 'moc' ); ?></a>
				<?php endif; ?>
			</div>
			<ul class="hero__facts">
				<li><?php moc_child_the_icon( 'flame', 'icon--sm' ); ?><?php esc_html_e( 'Roasted to order, never from a shelf', 'moc' ); ?></li>
				<li><?php moc_child_the_icon( 'truck', 'icon--sm' ); ?>
					<?php
					/* translators: %s: free shipping threshold, e.g. $50. */
					printf( esc_html__( 'Free shipping on orders over %s', 'moc' ), esc_html( wp_strip_all_tags( html_entity_decode( wc_price( moc_child_free_shipping_threshold(), array( 'decimals' => 0 ) ), ENT_QUOTES, 'UTF-8' ) ) ) );
					?>
				</li>
				<li><?php moc_child_the_icon( 'leaf', 'icon--sm' ); ?><?php esc_html_e( 'Bought directly from the farms we visit', 'moc' ); ?></li>
			</ul>
		</div>
		<?php if ( $moc_child_hero_id ) : ?>
			<figure class="hero__media">
				<?php
				echo wp_get_attachment_image(
					$moc_child_hero_id,
					'full',
					false,
					array(
						'class'         => 'hero__img hero',
						'loading'       => false,
						'fetchpriority' => 'high',
						'decoding'      => 'async',
						'sizes'         => '(min-width: 1024px) 50vw, 100vw',
					)
				);
				?>
			</figure>
		<?php endif; ?>
	</div>
</section>
