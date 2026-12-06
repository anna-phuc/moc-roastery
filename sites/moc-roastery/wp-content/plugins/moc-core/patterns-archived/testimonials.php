<?php
/**
 * Pattern moc/testimonials: three Quote blocks (text + citation) in the "quotes" grid. Add, remove or
 * reorder quotes in the editor; "moc-i-1" / "moc-i-2" stagger the reveal animation.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

$moc_core_quotes = array(
	array( __( 'The Da Lat Honey tastes like orange blossom in a V60.', 'moc' ), __( 'Hannah L.', 'moc' ), __( 'Portland', 'moc' ), 'quote moc-reveal' ),
	array( __( 'Fresh, roasted date on the bag, arrived in four days.', 'moc' ), __( 'Marco R.', 'moc' ), __( 'Berlin', 'moc' ), 'quote moc-reveal moc-i-1' ),
	array( __( 'Finally a phin blend that is dark without the bitterness.', 'moc' ), __( 'Thu P.', 'moc' ), __( 'Ho Chi Minh City', 'moc' ), 'quote moc-reveal moc-i-2' ),
);
?>
<!-- wp:group {"tagName":"section","className":"section"} -->
<section class="wp-block-group section"><!-- wp:group {"className":"wrap"} -->
<div class="wp-block-group wrap"><!-- wp:group {"className":"section-head moc-reveal"} -->
<div class="wp-block-group section-head moc-reveal"><!-- wp:group {"className":"section-head__title"} -->
<div class="wp-block-group section-head__title"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow"><?php esc_html_e( 'Kind words', 'moc' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading" id="quotes-h"><?php esc_html_e( 'What our customers say', 'moc' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"quotes"} -->
<div class="wp-block-group quotes">
<?php
foreach ( $moc_core_quotes as $moc_core_quote ) :
	?>
	<!-- wp:quote {"className":"<?php echo esc_attr( $moc_core_quote[3] ); ?>"} -->
<blockquote class="wp-block-quote <?php echo esc_attr( $moc_core_quote[3] ); ?>"><!-- wp:paragraph -->
<p><?php echo esc_html( $moc_core_quote[0] ); ?></p>
<!-- /wp:paragraph --><cite><strong><?php echo esc_html( $moc_core_quote[1] ); ?></strong>, <?php echo esc_html( $moc_core_quote[2] ); ?></cite></blockquote>
<!-- /wp:quote -->

<?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
