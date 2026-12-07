<?php
/**
 * Static copy only (Vercel, no PHP): demo forms. Nothing here runs on a normal request.
 *
 * While scripts/static-export.sh exports the site (wpp_is_static_export(), shared mu-plugin), every form printed
 * on the page gets templates in the footer: the success box rendered by moc_core_form_status() exactly as after a
 * real submit, the error summary, the field error line and the same checks + messages as the handlers in
 * form-contact.php and form-newsletter.php. shared/static-demo/static-demo-forms.js (added to the exported pages
 * only) validates in the browser and shows them – no request is sent, nothing is stored.
 * Shop features that need the server (search, shop filters, add to cart, cart, checkout, account) show a short
 * notice in WooCommerce's own message style instead of the static host's 403/405. Docs: docs/static-demo-forms.md.
 *
 * When a handler message changes, change it here too (same msgid, so translations stay shared).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remember that a form was printed on this page (called from moc_core_form_hidden_fields() while exporting).
 *
 * @param string|null $type Form type to add; null only reads.
 * @return string[] Form types printed so far.
 */
function moc_core_static_demo_mark( $type = null ) {
	static $types = array();

	if ( null !== $type && ! in_array( $type, $types, true ) ) {
		$types[] = $type;
	}

	return $types;
}

/**
 * Captured output of moc_core_form_status() for a given state.
 *
 * @param string $type    Form type.
 * @param string $status  sent|error.
 * @param string $success Success message.
 * @return string HTML.
 */
function moc_core_static_demo_status( $type, $status, $success = '' ) {
	ob_start();
	moc_core_form_status(
		$type,
		array(
			'status' => $status,
			'values' => array(),
			'errors' => array(),
		),
		$success
	);
	return (string) ob_get_clean();
}

/**
 * Checks of each form, in field order: the same rules and messages as moc_core_contact_validate() and
 * moc_core_newsletter_handle().
 *
 * @param string $type Form type.
 * @return array<string,array> Field name => list of [ rule, …args, message ].
 */
function moc_core_static_demo_rules( $type ) {
	$email = array(
		array( 'required', __( 'Please enter your email address.', 'moc' ) ),
		array( 'email', __( 'Please enter a valid email address, like name@example.com.', 'moc' ) ),
		array( 'length', 0, 100, __( 'Please enter a valid email address, like name@example.com.', 'moc' ) ),
	);

	if ( 'newsletter' === $type ) {
		return array( 'moc_email' => $email );
	}

	return array(
		'moc_name'    => array(
			array( 'required', __( 'Please enter your name.', 'moc' ) ),
			array( 'length', 2, 80, __( 'Your name should be between 2 and 80 characters.', 'moc' ) ),
		),
		'moc_email'   => $email,
		'moc_message' => array(
			array( 'required', __( 'Please write a message.', 'moc' ) ),
			array( 'length', 20, 1000000, __( 'Your message is a little short – please use at least 20 characters.', 'moc' ) ),
			array( 'length', 0, 2000, __( 'Your message is too long – please keep it under 2,000 characters.', 'moc' ) ),
		),
		'moc_consent' => array(
			array( 'checked', __( 'Please agree to the Privacy Policy so we can store your message.', 'moc' ) ),
		),
	);
}

/**
 * Footer: demo templates for every form printed on the page.
 *
 * @return void
 */
function moc_core_static_demo_print() {
	$forms = array(
		'contact'    => array( '#moc-contact-form', moc_core_setting_text( 'contact_success' ) ),
		'newsletter' => array( '#moc-newsletter', moc_core_setting_text( 'newsletter_done' ) ),
	);

	foreach ( moc_core_static_demo_mark() as $type ) {
		if ( ! isset( $forms[ $type ] ) ) {
			continue;
		}
		$form_cfg = moc_core_form_config( $type );
		$config   = array(
			'rules'     => moc_core_static_demo_rules( $type ),
			'wrap'      => '.field',
			'wrapClass' => 'field--error',
			'anchor'    => $form_cfg['anchor'],
		);
		if ( 'newsletter' === $type ) {
			$config['fields'] = array(
				'moc_email' => array(
					'wrap'        => '.inline-form',
					'wrapClass'   => '',
					'place'       => 'after',
					'describedBy' => 'first',
				),
			);
		}

		echo wpp_static_demo_templates( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup escaped by moc_core_form_status() / moc_core_form_error_html(); config escaped inside.
			$forms[ $type ][0],
			array(
				'success' => moc_core_static_demo_status( $type, 'sent', $forms[ $type ][1] ),
				'summary' => moc_core_static_demo_status( $type, 'error' ),
				'error'   => moc_core_form_error_html( '{{id}}', '{{message}}' ),
			),
			$config
		);
	}
}

/**
 * Site settings of the demo script: words of the notices and what needs the server.
 *
 * @param array $config Settings.
 * @return array
 */
function moc_core_static_demo_site( $config ) {
	$full = __( 'This static preview of Mộc Roastery shows the shop only.', 'moc' );

	return array_merge(
		(array) $config,
		array(
			'strings'   => array(
				'note'    => __( '(Demo – this preview does not send or store data.)', 'moc' ),
				/* translators: %s: sentence "This static preview of Mộc Roastery shows the shop only." */
				'cart'    => sprintf( __( '%s The cart and checkout work in the full WordPress version.', 'moc' ), $full ),
				/* translators: %s: sentence "This static preview of Mộc Roastery shows the shop only." */
				'account' => sprintf( __( '%s Customer accounts work in the full WordPress version.', 'moc' ), $full ),
				/* translators: %s: sentence "This static preview of Mộc Roastery shows the shop only." */
				'filter'  => sprintf( __( '%s Filtering and sorting work in the full WordPress version; browse the categories from the menu instead.', 'moc' ), $full ),
				/* translators: %s: sentence "This static preview of Mộc Roastery shows the shop only." */
				'search'  => sprintf( __( '%s Search works in the full WordPress version; browse the categories from the menu instead.', 'moc' ), $full ),
				/* translators: %s: sentence "This static preview of Mộc Roastery shows the shop only." */
				'generic' => sprintf( __( '%s This feature works in the full WordPress version.', 'moc' ), $full ),
				'close'   => __( 'Close message', 'moc' ),
			),
			// WooCommerce's own message box (theme style), as after "Add to cart".
			'noticeTpl' => '<div class="woocommerce-message">{{message}}</div>',
			'block'     => array(
				array(
					'sel'  => '.moc-search',
					'kind' => 'search',
				),
				array(
					'sel'  => '#moc-filter-form',
					'kind' => 'filter',
				),
			),
			'live'      => array(
				array(
					'sel'  => '#moc-filter-form',
					'kind' => 'filter',
				),
			),
			'links'     => array(
				array(
					're'   => '^(https?://[^/]+)?/(cart|checkout)(/|$|\\?)',
					'kind' => 'cart',
				),
				array(
					're'   => '^(https?://[^/]+)?/my-account(/|$|\\?)',
					'kind' => 'account',
				),
			),
		)
	);
}

if ( function_exists( 'wpp_is_static_export' ) && wpp_is_static_export() ) {
	add_action( 'wp_footer', 'moc_core_static_demo_print', 20 );
	add_filter( 'wpp_static_demo_site_config', 'moc_core_static_demo_site' );
}
