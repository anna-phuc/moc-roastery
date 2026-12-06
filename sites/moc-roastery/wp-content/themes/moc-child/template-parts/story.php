<?php
/**
 * Home: how we roast (image + text + link to Our Story).
 *
 * NOT LOADED since moc-child 0.9.0 (QC-BACKEND BE-MOC-01): the home page is the content of Pages › Home, built
 * from the moc-core block patterns (moc-core/patterns/). Kept for reference only; safe to remove.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

$moc_child_story_img = moc_child_image_id( 'roasting-beans-scoop' );
$moc_child_story     = get_page_by_path( 'our-story' );
?>
<section class="section section--alt" aria-labelledby="story-h">
	<div class="wrap split">
		<?php if ( $moc_child_story_img ) : ?>
			<figure class="split__img moc-reveal">
				<?php
				echo wp_get_attachment_image(
					$moc_child_story_img,
					'large',
					false,
					array(
						'loading' => 'lazy',
						'sizes'   => '(min-width: 1024px) 560px, 100vw',
					)
				);
				?>
			</figure>
		<?php endif; ?>
		<div class="moc-reveal" style="--i:1">
			<span class="eyebrow"><?php esc_html_e( 'How we roast', 'moc' ); ?></span>
			<h2 id="story-h"><?php esc_html_e( 'Twelve kilos at a time, by sound and smell.', 'moc' ); ?></h2>
			<p class="lead"><?php esc_html_e( 'Every batch is small enough to watch. We roast on Tuesdays and Fridays, rest the beans for three days, and ship the same week, so what reaches your kitchen is still waking up.', 'moc' ); ?></p>
			<p><?php esc_html_e( 'Our beans come from growers in Da Lat, Buon Ma Thuot, Son La and Khe Sanh whom we pay above the going rate, and whose region is printed on every bag.', 'moc' ); ?></p>
			<?php if ( $moc_child_story ) : ?>
				<a class="btn btn--secondary" href="<?php echo esc_url( get_permalink( $moc_child_story ) ); ?>"><?php esc_html_e( 'Read our story', 'moc' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>
