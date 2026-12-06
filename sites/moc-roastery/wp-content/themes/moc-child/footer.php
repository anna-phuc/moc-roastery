<?php
/**
 * Footer (replaces Storefront's footer.php): 4 columns (brand/custom logo + about, Shop categories, Learn =
 * `footer-learn` menu, Customer care = `moc_footer` menu) and the demo line on every page. Checkout gets a compact footer.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

$moc_child_compact = moc_child_is_compact_checkout();
$moc_child_full    = is_front_page() || is_404();
?>
		<?php if ( ! $moc_child_full ) : ?>
		</div><!-- .col-full -->
		<?php endif; ?>
	</div><!-- #content -->

	<footer id="colophon" class="footer<?php echo $moc_child_compact ? ' footer--compact' : ''; ?>">
		<div class="wrap">
			<?php if ( $moc_child_compact ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location'       => 'moc_footer',
						'container'            => 'nav',
						'container_class'      => 'footer__links',
						'container_aria_label' => __( 'Policies', 'moc' ),
						'depth'                => 1,
						'fallback_cb'          => false,
					)
				);
				?>
			<?php else : ?>
				<div class="footer__grid">
					<div>
						<?php moc_child_the_brand(); ?>
						<?php $moc_child_about = moc_child_site_setting( 'footer_about', __( 'Small-batch coffee roasted in Da Lat. Bought directly from farms across Vietnam’s highlands, roasted to order, shipped fresh.', 'moc' ) ); ?>
						<?php if ( '' !== trim( $moc_child_about ) ) : ?>
							<p class="footer__about"><?php echo wp_kses_post( $moc_child_about ); ?></p>
						<?php endif; ?>
					</div>

					<nav aria-labelledby="moc-footer-shop">
						<h2 id="moc-footer-shop"><?php esc_html_e( 'Shop', 'moc' ); ?></h2>
						<ul>
							<?php
							$moc_child_cats = get_terms(
								array(
									'taxonomy'   => 'product_cat',
									'hide_empty' => true,
									'orderby'    => 'menu_order',
									'parent'     => 0,
								)
							);
							foreach ( is_array( $moc_child_cats ) ? $moc_child_cats : array() as $moc_child_cat ) {
								printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $moc_child_cat ) ), esc_html( $moc_child_cat->name ) );
							}
							?>
						</ul>
					</nav>

					<nav aria-labelledby="moc-footer-learn">
						<?php // Appearance › Menus, location "Footer – Learn column" (BE-MOC-08); heading = the menu name. ?>
						<h2 id="moc-footer-learn"><?php echo esc_html( has_nav_menu( 'footer-learn' ) ? wp_get_nav_menu_name( 'footer-learn' ) : __( 'Learn', 'moc' ) ); ?></h2>
						<?php if ( has_nav_menu( 'footer-learn' ) ) : ?>
							<?php
							wp_nav_menu(
								array(
									'theme_location' => 'footer-learn',
									'container'      => false,
									'depth'          => 1,
									'fallback_cb'    => false,
								)
							);
							?>
						<?php else : ?>
							<ul>
								<?php
								// No menu assigned yet: the three pages the column always listed.
								foreach ( array( 'brew-guides', 'our-story', 'contact' ) as $moc_child_path ) {
									$moc_child_page = get_page_by_path( $moc_child_path );
									if ( $moc_child_page && 'publish' === $moc_child_page->post_status ) {
										printf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $moc_child_page ) ), esc_html( get_the_title( $moc_child_page ) ) );
									}
								}
								?>
							</ul>
						<?php endif; ?>
					</nav>

					<?php if ( has_nav_menu( 'moc_footer' ) ) : ?>
						<nav aria-labelledby="moc-footer-care">
							<h2 id="moc-footer-care"><?php esc_html_e( 'Customer care', 'moc' ); ?></h2>
							<?php
							wp_nav_menu(
								array(
									'theme_location' => 'moc_footer',
									'container'      => false,
									'depth'          => 1,
									'fallback_cb'    => false,
								)
							);
							?>
						</nav>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<p class="footer__demo"><?php esc_html_e( 'Portfolio demo website – not a real business', 'moc' ); ?></p>
		</div>
	</footer>

</div><!-- #page -->

<?php wp_footer(); ?>

</body>
</html>
