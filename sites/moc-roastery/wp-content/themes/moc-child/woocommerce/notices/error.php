<?php
/**
 * Show error messages – Mộc Roastery override.
 *
 * Only change (LAY-030): WooCommerce puts role="alert" on the <ul>, so its <li> items have no list parent
 * (axe "listitem", serious). The alert role moves to the box (a <div> keeping the woocommerce-error class
 * that WooCommerce's scripts look for); the list inside is a plain list.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/notices/error.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $notices ) {
	return;
}

?>
<div class="woocommerce-error" role="alert">
	<ul class="moc-notice-list">
		<?php foreach ( $notices as $notice ) : ?>
			<li<?php echo wc_get_notice_data_attr( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce helper, escapes its attributes. ?>>
				<?php echo wc_kses_notice( $notice['notice'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_kses_notice() filters the HTML. ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
