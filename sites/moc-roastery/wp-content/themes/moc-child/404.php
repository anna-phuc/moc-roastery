<?php
/**
 * 404 page: message, product search, "Back to home", three suggested products (best sellers).
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<div class="wrap err404">
		<p class="big" aria-hidden="true">404</p>
		<h1><?php esc_html_e( 'This page has gone cold.', 'moc' ); ?></h1>
		<p class="lead"><?php esc_html_e( 'We couldn’t find what you were looking for. Try a search, or head back and pour yourself something fresh.', 'moc' ); ?></p>
		<?php moc_child_product_search_form( 'moc-404-search', __( 'Search our products', 'moc' ) ); ?>
		<p class="err404__home"><a class="btn btn--secondary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'moc' ); ?></a></p>
	</div>

	<?php if ( shortcode_exists( 'products' ) ) : ?>
		<section class="wrap err404__more" aria-labelledby="moc-404-more">
			<h2 id="moc-404-more"><?php esc_html_e( 'Maybe one of these?', 'moc' ); ?></h2>
			<?php echo do_shortcode( '[products limit="3" columns="3" orderby="popularity"]' ); ?>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
