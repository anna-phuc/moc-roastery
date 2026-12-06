<?php
/**
 * Home: newsletter band on a parallax photo (dark overlay .76). The form is markup only until T20,
 * which renders the real one-row form ([moc_newsletter_form] in moc-core) in its place.
 *
 * NOT LOADED since moc-child 0.9.0 (QC-BACKEND BE-MOC-01): the home page is the content of Pages › Home, built
 * from the moc-core block patterns (moc-core/patterns/). Kept for reference only; safe to remove.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

$moc_child_band_img = moc_child_image_id( 'beans-closeup' );
?>
<section class="moc-parallax band" id="newsletter" aria-labelledby="nl-h">
	<?php
	if ( $moc_child_band_img ) {
		echo wp_get_attachment_image(
			$moc_child_band_img,
			'large',
			false,
			array(
				'class'   => 'moc-parallax__bg',
				'alt'     => '',
				'loading' => 'lazy',
				'sizes'   => '100vw',
			)
		);
	}
	?>
	<div class="wrap band__inner">
		<div class="moc-reveal">
			<span class="eyebrow"><?php esc_html_e( 'The Moc letter', 'moc' ); ?></span>
			<h2 id="nl-h"><?php esc_html_e( 'Fresh roast dates, brew notes, first pick of new lots.', 'moc' ); ?></h2>
			<p><?php esc_html_e( 'A short note when a new harvest lands. No noise.', 'moc' ); ?></p>
		</div>
		<div class="moc-reveal" style="--i:1">
			<?php if ( shortcode_exists( 'moc_newsletter_form' ) ) : ?>
				<?php echo do_shortcode( '[moc_newsletter_form]' ); ?>
			<?php else : ?>
				<form class="moc-newsletter" action="<?php echo esc_url( home_url( '/#newsletter' ) ); ?>" method="post">
					<label class="label" for="nl-email"><?php esc_html_e( 'Email address', 'moc' ); ?></label>
					<div class="inline-form">
						<input id="nl-email" type="email" name="moc_nl_email" autocomplete="email" placeholder="<?php esc_attr_e( 'you@example.com', 'moc' ); ?>" required>
						<button class="btn btn--primary" type="submit"><?php esc_html_e( 'Subscribe', 'moc' ); ?></button>
					</div>
					<p class="note"><?php esc_html_e( 'We’ll only use your email to send the newsletter.', 'moc' ); ?></p>
				</form>
			<?php endif; ?>
		</div>
	</div>
</section>
