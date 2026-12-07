<?php
/**
 * Themed select + date picker for the forms of this plugin (assets/js/form-controls.js +
 * assets/css/form-controls.css, ported from the An Khang Dental template – docs/form-controls-ux.md in the
 * project root).
 *
 * Desktop with a fine pointer only; phones/tablets keep the native pickers, kept light by moc-child main.css
 * (`color-scheme: only light` + `accent-color`). Without JavaScript the native fields work as before.
 * The selectWoo boxes of WooCommerce and the theme (shop sort, product options, country/state) are not
 * touched by this script (it skips `.select2-hidden-accessible`); the theme restyles them with the same look.
 *
 * Date fields: moc_core_form_field() with 'type' => 'date' prints a native `<input type="date">`; pass the
 * rules in 'attrs' from the same PHP source the server validates with: `min` / `max` (YYYY-MM-DD),
 * `data-moc-fc-closed-days` (JS weekdays 0 = Sunday … 6, comma-separated) and `data-moc-fc-disabled-dates`
 * (YYYY-MM-DD, comma-separated). Moc has no date field today.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the form-controls stylesheet and script. The stylesheet goes into <head> (small enough for core
 * to print it inline) on pages known to hold a form with a select or a date field; the script (deferred,
 * footer) and, anywhere else, the stylesheet are enqueued by moc_core_form_field() when such a field is printed.
 * Runs after the theme registered its stylesheet (priority 40) so the theme's field styles come first.
 *
 * @return void
 */
function moc_core_register_form_controls() {
	$css = MOC_CORE_DIR . 'assets/css/form-controls.css';
	$js  = MOC_CORE_DIR . 'assets/js/form-controls.js';

	wp_register_style(
		'moc-core-form-controls',
		plugins_url( 'assets/css/form-controls.css', MOC_CORE_FILE ),
		wp_style_is( 'moc-child-main', 'registered' ) ? array( 'moc-child-main' ) : array(),
		MOC_CORE_VERSION . '.' . ( file_exists( $css ) ? (string) filemtime( $css ) : '0' )
	);
	if ( file_exists( $css ) ) {
		wp_style_add_data( 'moc-core-form-controls', 'path', $css );
	}

	wp_register_script(
		'moc-core-form-controls',
		plugins_url( 'assets/js/form-controls.js', MOC_CORE_FILE ),
		array(),
		MOC_CORE_VERSION . '.' . ( file_exists( $js ) ? (string) filemtime( $js ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script( 'moc-core-form-controls', 'window.mocFormControls = ' . wp_json_encode( moc_core_form_controls_config() ) . ';', 'before' );

	/**
	 * Whether to load the form-controls stylesheet in <head> on this page.
	 *
	 * @param bool $load Default: the page holds the contact form (shortcode or block).
	 */
	if ( apply_filters( 'moc_core_enqueue_form_controls', moc_core_page_has_form_controls() ) ) {
		wp_enqueue_style( 'moc-core-form-controls' );
	}
}
add_action( 'wp_enqueue_scripts', 'moc_core_register_form_controls', 50 );

/**
 * Whether the current singular page prints a form with a select or a date field (the contact form,
 * as the [moc_contact_form] shortcode or the moc/contact-form block).
 *
 * @return bool
 */
function moc_core_page_has_form_controls() {
	if ( ! is_singular() ) {
		return false;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	return has_shortcode( $post->post_content, 'moc_contact_form' ) || has_block( 'moc/contact-form', $post );
}

/**
 * Settings and strings for form-controls.js (window.mocFormControls).
 *
 * @return array
 */
function moc_core_form_controls_config() {
	$config = array(
		// Typed / shown date: month, day, year with "/" (en_US); the submitted value is always YYYY-MM-DD.
		'dateOrder'     => 'mdy',
		'dateSeparator' => '/',
		'weekStart'     => (int) get_option( 'start_of_week', 0 ),
		// Popups stay inside <main> (axe "region"); <main> does not clip (no overflow:hidden / transform).
		'popupHost'     => 'main',
		'i18n'          => array(
			'placeholder' => _x( 'MM/DD/YYYY', 'date field placeholder, same order as the typed date', 'moc' ),
			'format'      => __( 'Type the date as MM/DD/YYYY, or use the calendar button.', 'moc' ),
			'choose'      => __( 'Choose date', 'moc' ),
			/* translators: %s: selected date such as "Monday, December 14, 2026". */
			'change'      => __( 'Change date, %s', 'moc' ),
			'dialog'      => __( 'Choose date', 'moc' ),
			'prevMonth'   => __( 'Previous month', 'moc' ),
			'nextMonth'   => __( 'Next month', 'moc' ),
			'today'       => __( 'Today', 'moc' ),
			'clear'       => __( 'Clear', 'moc' ),
		),
	);

	/**
	 * Filter the form-controls settings (date order mdy|dmy|ymd, separator, week start, strings).
	 *
	 * @param array $config Settings.
	 */
	return (array) apply_filters( 'moc_core_form_controls_config', $config );
}

/**
 * Enqueue the form controls (called for every select/date field printed by moc_core_form_field()).
 *
 * @return void
 */
function moc_core_form_controls_enqueue() {
	if ( wp_style_is( 'moc-core-form-controls', 'registered' ) && ! wp_style_is( 'moc-core-form-controls', 'enqueued' ) ) {
		wp_enqueue_style( 'moc-core-form-controls' );
	}
	if ( wp_script_is( 'moc-core-form-controls', 'registered' ) && ! wp_script_is( 'moc-core-form-controls', 'enqueued' ) ) {
		wp_enqueue_script( 'moc-core-form-controls' );
	}
}
