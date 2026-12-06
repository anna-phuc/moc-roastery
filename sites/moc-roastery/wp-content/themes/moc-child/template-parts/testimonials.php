<?php
/**
 * Home: three customer quotes (fictional, static – product reviews and comments are off).
 *
 * NOT LOADED since moc-child 0.9.0 (QC-BACKEND BE-MOC-01): the home page is the content of Pages › Home, built
 * from the moc-core block patterns (moc-core/patterns/). Kept for reference only; safe to remove.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

$moc_child_quotes = array(
	array(
		'text' => __( 'The Da Lat Honey tastes like orange blossom in a V60.', 'moc' ),
		'name' => __( 'Hannah L.', 'moc' ),
		'city' => __( 'Portland', 'moc' ),
	),
	array(
		'text' => __( 'Fresh, roasted date on the bag, arrived in four days.', 'moc' ),
		'name' => __( 'Marco R.', 'moc' ),
		'city' => __( 'Berlin', 'moc' ),
	),
	array(
		'text' => __( 'Finally a phin blend that is dark without the bitterness.', 'moc' ),
		'name' => __( 'Thu P.', 'moc' ),
		'city' => __( 'Ho Chi Minh City', 'moc' ),
	),
);
?>
<section class="section" aria-labelledby="quotes-h">
	<div class="wrap">
		<div class="section-head moc-reveal">
			<div>
				<span class="eyebrow"><?php esc_html_e( 'Kind words', 'moc' ); ?></span>
				<h2 id="quotes-h"><?php esc_html_e( 'What our customers say', 'moc' ); ?></h2>
			</div>
		</div>
		<div class="quotes">
			<?php foreach ( $moc_child_quotes as $moc_child_i => $moc_child_quote ) : ?>
				<figure class="quote moc-reveal" style="--i:<?php echo (int) $moc_child_i; ?>">
					<span class="mark" aria-hidden="true">&ldquo;</span>
					<blockquote><p><?php echo esc_html( $moc_child_quote['text'] ); ?></p></blockquote>
					<figcaption><strong><?php echo esc_html( $moc_child_quote['name'] ); ?></strong>, <?php echo esc_html( $moc_child_quote['city'] ); ?></figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
