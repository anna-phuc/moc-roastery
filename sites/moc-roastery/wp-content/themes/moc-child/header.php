<?php
/**
 * Header (replaces Storefront's header.php; keeps its wrappers and content hooks).
 *
 * Announcement bar, brand, primary navigation (desktop list ≥ 1024 px, <details> panel below),
 * product search, account and cart. Checkout gets a compact header (logo + "Secure checkout").
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

$moc_child_compact  = moc_child_is_compact_checkout();
$moc_child_full     = is_front_page() || is_404();
$moc_child_announce = moc_child_announcement();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e( 'Skip to content', 'moc' ); ?></a>

<div id="page" class="hfeed site">
	<?php if ( $moc_child_announce ) : ?>
		<?php // Settings › Mộc Roastery › Announcement bar (moc-core, BE-MOC-04). Text and extra are escaped HTML. ?>
		<aside class="announce" aria-label="<?php esc_attr_e( 'Announcement', 'moc' ); ?>">
			<?php if ( '' !== $moc_child_announce['link'] ) : ?>
				<a href="<?php echo esc_url( $moc_child_announce['link'] ); ?>"><?php echo wp_kses_post( $moc_child_announce['text'] ); ?></a>
			<?php else : ?>
				<?php echo wp_kses_post( $moc_child_announce['text'] ); ?>
			<?php endif; ?>
			<?php if ( '' !== trim( wp_strip_all_tags( $moc_child_announce['extra'] ) ) ) : ?>
				<span class="announce__extra"> <span aria-hidden="true">&middot;</span> <?php echo wp_kses_post( $moc_child_announce['extra'] ); ?></span>
			<?php endif; ?>
		</aside>
	<?php endif; ?>

	<header id="masthead" class="header">
		<div class="wrap header__row">
			<?php moc_child_the_brand(); ?>

			<?php if ( $moc_child_compact ) : ?>
				<p class="secure"><?php moc_child_the_icon( 'lock', 'icon--sm' ); ?><?php esc_html_e( 'Secure checkout', 'moc' ); ?></p>
			<?php else : ?>
				<?php if ( has_nav_menu( 'primary' ) ) : ?>
					<nav class="nav-desktop" aria-label="<?php esc_attr_e( 'Primary', 'moc' ); ?>">
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'primary',
								'container'      => false,
								'menu_class'     => 'moc-nav__list',
								'depth'          => 2,
								'fallback_cb'    => false,
							)
						);
						?>
					</nav>
				<?php endif; ?>

				<div class="header__tools">
					<details class="header-search">
						<summary class="icon-btn" aria-label="<?php esc_attr_e( 'Search products', 'moc' ); ?>"><?php moc_child_the_icon( 'search' ); ?></summary>
						<div class="header-search__panel">
							<?php moc_child_product_search_form( 'moc-header-search' ); ?>
						</div>
					</details>
					<a class="icon-btn icon-btn--account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'My account', 'moc' ); ?>"><?php moc_child_the_icon( 'user' ); ?></a>
					<div class="moc-minicart">
						<?php echo wp_kses( moc_child_cart_link(), moc_child_cart_link_kses() ); ?>
						<?php if ( moc_child_show_mini_cart_panel() ) : ?>
							<div class="moc-minicart__panel">
								<p class="moc-minicart__title"><?php esc_html_e( 'Your cart', 'moc' ); ?></p>
								<div class="widget_shopping_cart_content"><?php woocommerce_mini_cart(); ?></div>
							</div>
						<?php endif; ?>
					</div>
					<?php if ( has_nav_menu( 'primary' ) ) : ?>
						<details class="nav-mobile">
							<summary class="icon-btn" aria-label="<?php esc_attr_e( 'Menu', 'moc' ); ?>"><?php moc_child_the_icon( 'menu' ); ?></summary>
							<nav class="nav-mobile__panel" aria-label="<?php esc_attr_e( 'Mobile', 'moc' ); ?>">
								<?php
								wp_nav_menu(
									array(
										'theme_location' => 'primary',
										'container'      => false,
										'menu_class'     => 'moc-mnav__list',
										'depth'          => 2,
										'fallback_cb'    => false,
									)
								);
								?>
								<a class="nav-mobile__account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My Account', 'moc' ); ?></a>
							</nav>
						</details>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<?php
	/**
	 * Storefront hook: breadcrumb (WooCommerce) – removed on the front page and 404.
	 */
	do_action( 'storefront_before_content' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Storefront (parent theme) hook.
	?>

	<div id="content" class="site-content" tabindex="-1">
		<?php if ( ! $moc_child_full ) : ?>
		<div class="col-full">
		<?php endif; ?>

		<?php
		/**
		 * Storefront hook: WooCommerce notices.
		 */
		do_action( 'storefront_content_top' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Storefront (parent theme) hook.
