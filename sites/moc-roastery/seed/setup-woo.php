<?php
/**
 * Mộc Roastery – WooCommerce store configuration.
 *
 * Run by seed/setup.sh with `wp eval-file`. Idempotent: every step compares the current
 * value first and only writes what differs. Nothing is deleted.
 *
 * T02: classic (shortcode) Cart and Checkout pages, Cash on Delivery for the SQLite spike.
 * T03: currency, selling/shipping locations, tax, shipping zones, payments, accounts,
 *      reviews, coupons, free-shipping threshold.
 *
 * @package Moc_Roastery_Seed
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce is not active – run seed/setup.sh first.' );
}

/**
 * Update an option only when the stored value differs.
 *
 * @param string $name  Option name.
 * @param mixed  $value Expected value.
 * @return void
 */
function moc_seed_set_option( $name, $value ) {
	if ( get_option( $name ) !== $value ) {
		update_option( $name, $value );
		WP_CLI::log( sprintf( '• option %s updated', $name ) );
	}
}

/**
 * Merge settings into a gateway/settings array option, writing only when something changed.
 *
 * @param string $name     Option name (array).
 * @param array  $settings Keys and values that must be set.
 * @return void
 */
function moc_seed_merge_option( $name, array $settings ) {
	$current = get_option( $name, array() );
	$current = is_array( $current ) ? $current : array();
	$merged  = array_merge( $current, $settings );
	if ( $merged !== $current ) {
		update_option( $name, $merged );
		WP_CLI::log( sprintf( '• option %s updated', $name ) );
	}
}

/**
 * Make a WooCommerce page use the classic shortcode instead of the block.
 *
 * @param string $option    Page id option, e.g. woocommerce_cart_page_id.
 * @param string $shortcode Shortcode tag without brackets.
 * @return void
 */
function moc_seed_classic_page( $option, $shortcode ) {
	$page = get_post( (int) get_option( $option ) );
	if ( ! $page ) {
		WP_CLI::warning( sprintf( 'Page for %s not found.', $option ) );
		return;
	}
	$content = sprintf( '<!-- wp:shortcode -->[%s]<!-- /wp:shortcode -->', $shortcode );
	if ( $page->post_content !== $content ) {
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => $content,
			)
		);
		WP_CLI::log( sprintf( '• page #%d uses [%s]', $page->ID, $shortcode ) );
	}
}

// T02 – classic Cart / Checkout (the hooks and field filters of the plan work on these).
moc_seed_classic_page( 'woocommerce_cart_page_id', 'woocommerce_cart' );
moc_seed_classic_page( 'woocommerce_checkout_page_id', 'woocommerce_checkout' );

// T02 – Cash on Delivery: an offline method that needs no keys.
moc_seed_merge_option(
	'woocommerce_cod_settings',
	array(
		'enabled'            => 'yes',
		'title'              => 'Cash on delivery',
		'description'        => 'Pay in cash when your coffee arrives. This is a demo shop: no order is shipped.',
		'instructions'       => 'Please have the order total ready in cash when your parcel arrives.', // E2E-002: no demo sentence here (it is in the email footer once).
		'enable_for_methods' => array(),
		'enable_for_virtual' => 'yes',
	)
);

/*
 * T03 – General: fictional store address in Da Lat, sell and ship everywhere, USD, no tax.
 * New visitors default to the United States (filter in moc-core/includes/store.php).
 */
moc_seed_set_option( 'woocommerce_store_address', '8 Mimosa Lane, Ward 10' );
moc_seed_set_option( 'woocommerce_store_address_2', '' );
moc_seed_set_option( 'woocommerce_store_city', 'Da Lat' );
moc_seed_set_option( 'woocommerce_default_country', 'VN' );
moc_seed_set_option( 'woocommerce_store_postcode', '66100' );
moc_seed_set_option( 'woocommerce_default_customer_address', 'base' );
moc_seed_set_option( 'woocommerce_allowed_countries', 'all' );
moc_seed_set_option( 'woocommerce_ship_to_countries', '' );
moc_seed_set_option( 'woocommerce_calc_taxes', 'no' );
moc_seed_set_option( 'woocommerce_currency', 'USD' );
moc_seed_set_option( 'woocommerce_currency_pos', 'left' );
moc_seed_set_option( 'woocommerce_price_thousand_sep', ',' );
moc_seed_set_option( 'woocommerce_price_decimal_sep', '.' );
moc_seed_set_option( 'woocommerce_price_num_decimals', '2' );
moc_seed_set_option( 'woocommerce_weight_unit', 'g' );
moc_seed_set_option( 'woocommerce_dimension_unit', 'cm' );

// T03 – Accounts: guest checkout on, optional account at checkout and on My account, reviews off.
moc_seed_set_option( 'woocommerce_enable_guest_checkout', 'yes' );
moc_seed_set_option( 'woocommerce_enable_checkout_login_reminder', 'yes' );
moc_seed_set_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
moc_seed_set_option( 'woocommerce_enable_myaccount_registration', 'yes' );
moc_seed_set_option( 'woocommerce_registration_generate_username', 'yes' );
moc_seed_set_option( 'woocommerce_registration_generate_password', 'yes' );
moc_seed_set_option( 'woocommerce_enable_reviews', 'no' );
moc_seed_set_option( 'woocommerce_enable_coupons', 'yes' );
// `moc_free_shipping_threshold` is no longer written (BE-MOC-03): the threshold is the Free shipping method's
// minimum order amount (below). An existing option is left in place; moc-core reads it only without WooCommerce.

// T16 – Lean checkout (Customizer › WooCommerce › Checkout): no Company, no Address line 2, phone optional.
// moc-child/inc/checkout.php also removes the two fields with filters, so the result does not depend on these options.
moc_seed_set_option( 'woocommerce_checkout_company_field', 'hidden' );
moc_seed_set_option( 'woocommerce_checkout_address_2_field', 'hidden' );
moc_seed_set_option( 'woocommerce_checkout_phone_field', 'optional' );
// T16 – Cash on Delivery listed (and pre-selected) first, Cheque second (design checkout.html).
moc_seed_merge_option(
	'woocommerce_gateway_order',
	array(
		'cod'    => 0,
		'cheque' => 1,
		'bacs'   => 2,
	)
);

/*
 * T17 – Order emails in the brand: logo (PNG rendered from the header brand, moc-child/assets/img/logo-email.png),
 * cream/moss/espresso colours from design.md, the demo line in the footer, sender name. Colours are not synced
 * from the theme (Storefront has no theme.json palette), so they are set here.
 */
moc_seed_set_option( 'woocommerce_email_auto_sync_with_theme', 'no' );
moc_seed_set_option( 'woocommerce_email_header_image', get_theme_root_uri( 'moc-child' ) . '/moc-child/assets/img/logo-email.png' );
moc_seed_set_option( 'woocommerce_email_header_image_width', '180' );
moc_seed_set_option( 'woocommerce_email_header_alignment', 'left' );
moc_seed_set_option( 'woocommerce_email_base_color', '#3F5A2E' );
moc_seed_set_option( 'woocommerce_email_background_color', '#F7F1E6' );
moc_seed_set_option( 'woocommerce_email_body_background_color', '#FFFDF8' );
moc_seed_set_option( 'woocommerce_email_text_color', '#2B1D14' );
moc_seed_set_option( 'woocommerce_email_footer_text_color', '#65523F' );
moc_seed_set_option( 'woocommerce_email_font_family', 'Helvetica' );
// E2E-002: the demo line appears once, in the footer, short and neutral (it no longer contradicts "on its way").
// A newline instead of <br />: wpautop() turns it into <br /> in HTML and it stays a line break in the text part.
moc_seed_set_option( 'woocommerce_email_footer_text', "{site_title} · Small-batch coffee roasted in Da Lat\nPortfolio demo website – not a real business." );
moc_seed_set_option( 'woocommerce_email_from_name', 'Mộc Roastery' );
// E2E-001: every WooCommerce email is sent as multipart/alternative – the HTML part plus a text/plain part
// built by WooCommerce from its plain-text templates (WC_Email::handle_multipart()).
foreach ( WC()->mailer()->get_emails() as $moc_email ) {
	if ( $moc_email instanceof WC_Email && 'multipart' !== $moc_email->get_option( 'email_type' ) ) {
		moc_seed_merge_option( $moc_email->get_option_key(), array( 'email_type' => 'multipart' ) );
	}
}
// Customer subjects carry the order number (the admin "new order" subject already does).
moc_seed_merge_option( 'woocommerce_customer_processing_order_settings', array( 'subject' => 'Your {site_title} order #{order_number} has been received' ) );
moc_seed_merge_option( 'woocommerce_customer_on_hold_order_settings', array( 'subject' => 'Your {site_title} order #{order_number} is on hold until payment arrives' ) );
moc_seed_merge_option( 'woocommerce_customer_completed_order_settings', array( 'subject' => 'Your {site_title} order #{order_number} is on its way' ) );

// T03 – Payments: Cash on Delivery (above) + Cheque on, bank transfer off.
moc_seed_merge_option(
	'woocommerce_cheque_settings',
	array(
		'enabled'      => 'yes',
		'title'        => 'Check payment',
		'description'  => 'Send a check after placing your order. This is a demo shop: no payment is collected.',
		'instructions' => 'Make your check payable to Mộc Roastery. We roast and ship your order once the check has cleared.', // E2E-002.
	)
);
moc_seed_merge_option( 'woocommerce_bacs_settings', array( 'enabled' => 'no' ) );

/**
 * Find a shipping zone by name, or create it.
 *
 * @param string $name  Zone name.
 * @param int    $order Zone order (lower matches first).
 * @return WC_Shipping_Zone
 */
function moc_seed_zone( $name, $order ) {
	foreach ( WC_Shipping_Zones::get_zones() as $data ) {
		if ( $data['zone_name'] === $name ) {
			return new WC_Shipping_Zone( (int) $data['id'] );
		}
	}
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( $name );
	$zone->set_zone_order( $order );
	$zone->save();
	WP_CLI::log( sprintf( '• shipping zone "%s" created (#%d)', $name, $zone->get_id() ) );
	return $zone;
}

/**
 * Make sure a zone has exactly the given locations and one instance of each method with the given settings.
 *
 * @param WC_Shipping_Zone $zone      Zone.
 * @param int              $order     Zone order.
 * @param array            $locations List of array( code, type ).
 * @param array            $methods   Method id => array( 'order' => int, 'settings' => array ).
 * @return void
 */
function moc_seed_zone_setup( WC_Shipping_Zone $zone, $order, array $locations, array $methods ) {
	$want = array();
	foreach ( $locations as $loc ) {
		$want[] = $loc[1] . ':' . $loc[0];
	}
	$have = array();
	foreach ( $zone->get_zone_locations() as $loc ) {
		$have[] = $loc->type . ':' . $loc->code;
	}
	sort( $want );
	sort( $have );
	$changed = false;
	if ( $want !== $have ) {
		$zone->clear_locations();
		foreach ( $locations as $loc ) {
			$zone->add_location( $loc[0], $loc[1] );
		}
		$changed = true;
	}
	if ( (int) $zone->get_zone_order() !== $order ) {
		$zone->set_zone_order( $order );
		$changed = true;
	}
	if ( $changed ) {
		$zone->save();
		WP_CLI::log( sprintf( '• shipping zone "%s" locations/order updated', $zone->get_zone_name() ) );
	}

	global $wpdb;
	$existing = array();
	foreach ( $zone->get_shipping_methods() as $instance_id => $method ) {
		$existing[ $method->id ] = (int) $instance_id;
	}
	foreach ( $methods as $method_id => $conf ) {
		if ( ! isset( $existing[ $method_id ] ) ) {
			$existing[ $method_id ] = (int) $zone->add_shipping_method( $method_id );
			WP_CLI::log( sprintf( '• %s added to "%s" (instance %d)', $method_id, $zone->get_zone_name(), $existing[ $method_id ] ) );
		}
		$instance_id = $existing[ $method_id ];
		$option = sprintf( 'woocommerce_%s_%d_settings', $method_id, $instance_id );
		moc_seed_merge_option( $option, $conf['settings'] );
		// Values the shop owner edits in WooCommerce (e.g. the free shipping minimum, BE-MOC-03): written only when missing.
		if ( ! empty( $conf['defaults'] ) ) {
			$current = get_option( $option, array() );
			$current = is_array( $current ) ? $current : array();
			$missing = array_diff_key( $conf['defaults'], $current );
			if ( $missing ) {
				moc_seed_merge_option( $option, $missing );
			}
		}
		$current_order = (int) $wpdb->get_var( $wpdb->prepare( "SELECT method_order FROM {$wpdb->prefix}woocommerce_shipping_zone_methods WHERE instance_id = %d", $instance_id ) );
		if ( $current_order !== $conf['order'] ) {
			$wpdb->update( $wpdb->prefix . 'woocommerce_shipping_zone_methods', array( 'method_order' => $conf['order'] ), array( 'instance_id' => $instance_id ) );
		}
	}
}

/*
 * T03 – Shipping: "United States" flat $6 and "Rest of world" flat $15 (all continents; the US
 * zone is matched first because of its lower order). Free shipping from $50 (checked before
 * coupon discounts, same as the free-shipping bar which uses the cart subtotal) or with a
 * free-shipping coupon (FREESHIP).
 */
$moc_free = array(
	'order'    => 1,
	'settings' => array(
		'title'            => 'Free shipping',
		'requires'         => 'either',
		'ignore_discounts' => 'yes',
	),
	// The one source of the free shipping minimum shown across the site (moc-core reads it); set once, then
	// edited in WooCommerce › Settings › Shipping – a new seed run does not overwrite it.
	'defaults' => array( 'min_amount' => '50' ),
);
moc_seed_zone_setup(
	moc_seed_zone( 'United States', 0 ),
	0,
	array( array( 'US', 'country' ) ),
	array(
		'free_shipping' => $moc_free,
		'flat_rate'     => array(
			'order'    => 2,
			'settings' => array(
				'title'      => 'Flat rate',
				'tax_status' => 'none',
				'cost'       => '6',
			),
		),
	)
);
moc_seed_zone_setup(
	moc_seed_zone( 'Rest of world', 1 ),
	1,
	array(
		array( 'AF', 'continent' ),
		array( 'AN', 'continent' ),
		array( 'AS', 'continent' ),
		array( 'EU', 'continent' ),
		array( 'NA', 'continent' ),
		array( 'OC', 'continent' ),
		array( 'SA', 'continent' ),
	),
	array(
		'free_shipping' => $moc_free,
		'flat_rate'     => array(
			'order'    => 2,
			'settings' => array(
				'title'      => 'International flat rate',
				'tax_status' => 'none',
				'cost'       => '15',
			),
		),
	)
);
WC_Cache_Helper::get_transient_version( 'shipping', true );

/**
 * Create a coupon once (matched by code) and keep its main settings.
 *
 * @param string $code  Coupon code.
 * @param array  $props Coupon properties.
 * @return void
 */
function moc_seed_coupon( $code, array $props ) {
	$id     = wc_get_coupon_id_by_code( $code );
	$coupon = new WC_Coupon( $id ? $id : 0 );
	if ( ! $id ) {
		$coupon->set_code( $code );
	}
	$coupon->set_props( $props );
	if ( ! $id || $coupon->get_changes() ) {
		$coupon->save();
		WP_CLI::log( sprintf( '• coupon %s saved (#%d)', $code, $coupon->get_id() ) );
	}
}

// T03 – Coupons.
moc_seed_coupon(
	'moc10',
	array(
		'description'    => '10% off the whole order (demo coupon).',
		'discount_type'  => 'percent',
		'amount'         => '10',
		'individual_use' => false,
		'free_shipping'  => false,
	)
);
moc_seed_coupon(
	'freeship',
	array(
		'description'   => 'Free shipping on any order (demo coupon).',
		'discount_type' => 'fixed_cart',
		'amount'        => '0',
		'free_shipping' => true,
	)
);

WP_CLI::success( 'Store configuration checked.' );
