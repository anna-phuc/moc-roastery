<?php
/**
 * Business information in one place (QC-BACKEND BE-MOC-04, BE-MOC-07): Settings › Mộc Roastery.
 *
 * One array option, `moc_site_settings`, edited with the Settings API (capability `manage_options`):
 * - Announcement bar: on/off, message, second message (hidden on small screens), optional link.
 * - Orders: handling time ("48 hours"), used by the announcement bar, the product perks, the thank-you
 *   message, category meta descriptions and the [moc_handling_time] shortcode; order thank-you message and
 *   empty cart message (BE-MOC-07).
 * - Forms (BE-MOC-14): contact form topics (one per line), reply-time promise, contact and newsletter
 *   thank-you messages. Field labels and validation errors stay translatable strings (languages/moc.pot).
 * - Contact and footer: email, street address, city, country, opening hours, footer introduction.
 *
 * Nothing is written on activation: moc_core_settings() fills every missing key with the default, and the
 * defaults are exactly the strings the site showed before this page existed, so the front end does not change
 * until an administrator saves a new value.
 *
 * Shortcodes for page content: [moc_handling_time], [moc_email], [moc_address], [moc_hours]
 * (and [moc_free_shipping_threshold], free-shipping-bar.php). The same shortcodes can be used in the
 * announcement messages; moc_core_render_inline() expands only these "inline" shortcodes.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Option name.
 */
const MOC_CORE_SETTINGS_OPTION = 'moc_site_settings';

/**
 * Default values (= the copy the site shipped with).
 *
 * @return array<string, string|int>
 */
function moc_core_settings_defaults() {
	return array(
		'announce_enabled' => 1,
		/* translators: Default announcement bar message; keep the shortcode, it prints the free shipping minimum. */
		'announce_text'    => __( 'Free shipping on orders over [moc_free_shipping_threshold]', 'moc' ),
		/* translators: Default second announcement message; keep the shortcode, it prints the handling time. */
		'announce_extra'   => __( 'Roasted in Da Lat, packed within [moc_handling_time]', 'moc' ),
		'announce_link'    => '',
		'handling_time'    => __( '48 hours', 'moc' ),
		/* translators: Default thank-you message after an order; keep the shortcode, it prints the handling time. */
		'thankyou_text'    => __( 'Thank you – your order has been received. We roast to order and pack within [moc_handling_time].', 'moc' ),
		'empty_cart_text'  => __( 'Fresh beans are roasted every week in Da Lat. Start with one of our favourites.', 'moc' ),
		'contact_topics'   => implode(
			"\n",
			array(
				__( 'Order question', 'moc' ),
				__( 'Wholesale', 'moc' ),
				__( 'Brewing help', 'moc' ),
				__( 'Other', 'moc' ),
			)
		),
		'contact_reply'    => __( 'We reply within one working day.', 'moc' ),
		'contact_success'  => __( 'Thank you – your message has been sent. We will reply within one working day.', 'moc' ),
		'newsletter_done'  => __( 'You’re on the list. Thank you for subscribing!', 'moc' ),
		'email'            => 'hello@mocroastery.example',
		'street'           => '8 Mimosa Lane, Ward 10',
		'city'             => 'Da Lat',
		'country'          => 'VN',
		'hours'            => __( 'Tuesday to Sunday, 8:00 to 17:00', 'moc' ),
		'footer_about'     => __( 'Small-batch coffee roasted in Da Lat. Bought directly from farms across Vietnam’s highlands, roasted to order, shipped fresh.', 'moc' ),
	);
}

/**
 * Saved settings merged over the defaults.
 *
 * @return array<string, string|int>
 */
function moc_core_settings() {
	$saved = get_option( MOC_CORE_SETTINGS_OPTION, array() );
	$saved = is_array( $saved ) ? array_intersect_key( $saved, moc_core_settings_defaults() ) : array();

	/**
	 * Filter the site settings (business information) after defaults are applied.
	 *
	 * @param array $settings Settings.
	 */
	return (array) apply_filters( 'moc_core_settings', wp_parse_args( $saved, moc_core_settings_defaults() ) );
}

/**
 * One setting.
 *
 * @param string $key Setting key.
 * @return string|int '' for an unknown key.
 */
function moc_core_setting( $key ) {
	$settings = moc_core_settings();
	return isset( $settings[ $key ] ) ? $settings[ $key ] : '';
}

/**
 * Non-empty lines of a "one item per line" field: plain text, up to 60 characters each, no duplicates.
 *
 * @param string $raw Field value.
 * @return string[]
 */
function moc_core_settings_lines( $raw ) {
	$lines = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$line = trim( mb_substr( sanitize_text_field( $line ), 0, 60 ) );
		if ( '' !== $line && ! in_array( $line, $lines, true ) ) {
			$lines[] = $line;
		}
	}
	return $lines;
}

/**
 * A message of the settings as plain text, inline shortcodes expanded (escape on output). Falls back to the
 * default when the saved value is empty.
 *
 * @param string $key Setting key.
 * @return string
 */
function moc_core_setting_text( $key ) {
	$value = trim( (string) moc_core_setting( $key ) );
	if ( '' === $value ) {
		$defaults = moc_core_settings_defaults();
		$value    = isset( $defaults[ $key ] ) ? (string) $defaults[ $key ] : '';
	}
	return moc_core_inline_text( $value );
}

/**
 * Order handling time, e.g. "48 hours" (plain text).
 *
 * @return string
 */
function moc_core_handling_time() {
	$value = trim( (string) moc_core_setting( 'handling_time' ) );
	return '' !== $value ? $value : (string) moc_core_settings_defaults()['handling_time'];
}

/**
 * Postal address as one line: "8 Mimosa Lane, Ward 10, Da Lat, Vietnam" (plain text).
 *
 * @return string
 */
function moc_core_address_line() {
	$settings = moc_core_settings();
	$country  = (string) $settings['country'];
	if ( '' !== $country && function_exists( 'WC' ) && WC()->countries ) {
		$countries = WC()->countries->get_countries();
		$country   = isset( $countries[ $country ] ) ? html_entity_decode( $countries[ $country ], ENT_QUOTES, 'UTF-8' ) : $country;
	}
	$parts = array_filter( array_map( 'trim', array( (string) $settings['street'], (string) $settings['city'], $country ) ), 'strlen' );
	return implode( ', ', $parts );
}

/*
 * ------------------------------------------------------------------------------------------------
 * Inline shortcodes: business values inside page content and inside the announcement messages.
 * ------------------------------------------------------------------------------------------------
 */

/**
 * Shortcodes that print one short plain value and may be used in settings fields and meta descriptions.
 *
 * @return string[]
 */
function moc_core_inline_shortcodes() {
	return array( 'moc_free_shipping_threshold', 'moc_handling_time', 'moc_email', 'moc_address', 'moc_hours' );
}

/**
 * Escape a short text and expand the inline shortcodes in it (other shortcodes stay as typed).
 *
 * @param string $text Text typed by an administrator.
 * @return string Safe HTML.
 */
function moc_core_render_inline( $text ) {
	$text = (string) $text;
	if ( false === strpos( $text, '[' ) ) {
		return esc_html( $text );
	}
	$parts = array();
	$text  = preg_replace_callback(
		'/' . get_shortcode_regex( moc_core_inline_shortcodes() ) . '/',
		static function ( $m ) use ( &$parts ) {
			$parts[] = do_shortcode_tag( $m );
			return "\x01" . ( count( $parts ) - 1 ) . "\x01";
		},
		$text
	);
	$html  = esc_html( (string) $text );
	return (string) preg_replace_callback(
		'/\x01(\d+)\x01/',
		static fn( $m ) => isset( $parts[ (int) $m[1] ] ) ? (string) $parts[ (int) $m[1] ] : '',
		$html
	);
}

/**
 * Expand only the inline shortcodes in HTML (no escaping; for text that is stripped or escaped afterwards).
 *
 * @param string $html HTML or text.
 * @return string
 */
function moc_core_expand_inline_shortcodes( $html ) {
	$html = (string) $html;
	if ( false === strpos( $html, '[moc_' ) ) {
		return $html;
	}
	return (string) preg_replace_callback( '/' . get_shortcode_regex( moc_core_inline_shortcodes() ) . '/', 'do_shortcode_tag', $html );
}

/**
 * Plain-text version of moc_core_render_inline() (for meta descriptions and esc_html() output).
 *
 * @param string $text Text.
 * @return string
 */
function moc_core_inline_text( $text ) {
	return trim( html_entity_decode( wp_strip_all_tags( moc_core_render_inline( $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/**
 * [moc_handling_time] – e.g. "48 hours".
 *
 * @return string
 */
function moc_core_shortcode_handling_time() {
	return esc_html( moc_core_handling_time() );
}
add_shortcode( 'moc_handling_time', 'moc_core_shortcode_handling_time' );

/**
 * [moc_email] – the shop email as text; [moc_email link="1"] as a mailto link.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function moc_core_shortcode_email( $atts ) {
	$atts  = shortcode_atts( array( 'link' => '0' ), $atts, 'moc_email' );
	$email = sanitize_email( (string) moc_core_setting( 'email' ) );
	if ( '' === $email ) {
		return '';
	}
	if ( in_array( strtolower( (string) $atts['link'] ), array( '1', 'yes', 'true' ), true ) ) {
		return '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
	}
	return esc_html( $email );
}
add_shortcode( 'moc_email', 'moc_core_shortcode_email' );

/**
 * [moc_address] – "8 Mimosa Lane, Ward 10, Da Lat, Vietnam".
 *
 * @return string
 */
function moc_core_shortcode_address() {
	return esc_html( moc_core_address_line() );
}
add_shortcode( 'moc_address', 'moc_core_shortcode_address' );

/**
 * [moc_hours] – opening hours of the tasting bar.
 *
 * @return string
 */
function moc_core_shortcode_hours() {
	return esc_html( (string) moc_core_setting( 'hours' ) );
}
add_shortcode( 'moc_hours', 'moc_core_shortcode_hours' );

/*
 * ------------------------------------------------------------------------------------------------
 * Announcement bar data (printed by the theme header).
 * ------------------------------------------------------------------------------------------------
 */

/**
 * Announcement bar content, or null when it is switched off / empty.
 *
 * @return array{text: string, extra: string, link: string}|null Text and extra are safe HTML; link is a raw URL.
 */
function moc_core_announcement() {
	$settings = moc_core_settings();
	if ( empty( $settings['announce_enabled'] ) ) {
		return null;
	}
	$text  = moc_core_render_inline( (string) $settings['announce_text'] );
	$extra = moc_core_render_inline( (string) $settings['announce_extra'] );
	if ( '' === trim( wp_strip_all_tags( $text . $extra ) ) ) {
		return null;
	}
	return array(
		'text'  => $text,
		'extra' => $extra,
		'link'  => (string) $settings['announce_link'],
	);
}

/*
 * ------------------------------------------------------------------------------------------------
 * Settings page.
 * ------------------------------------------------------------------------------------------------
 */

/**
 * Field definitions: key => [section, label, type, description].
 *
 * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
 */
function moc_core_settings_fields() {
	$inline = __( 'You can use [moc_free_shipping_threshold] and [moc_handling_time] here.', 'moc' );
	return array(
		'announce_enabled' => array( 'announce', __( 'Show the announcement bar', 'moc' ), 'checkbox', '' ),
		'announce_text'    => array( 'announce', __( 'Message', 'moc' ), 'text', $inline ),
		'announce_extra'   => array( 'announce', __( 'Second message', 'moc' ), 'text', __( 'Shown after the message on wider screens. Leave empty to hide.', 'moc' ) . ' ' . $inline ),
		'announce_link'    => array( 'announce', __( 'Link (optional)', 'moc' ), 'url', __( 'Makes the message a link, e.g. to a sale category or /shipping-returns/.', 'moc' ) ),
		'handling_time'    => array( 'orders', __( 'Handling time', 'moc' ), 'text', __( 'How long until an order leaves the roastery, e.g. "48 hours". Used in the announcement bar, product pages, the order thank-you message and [moc_handling_time].', 'moc' ) ),
		'thankyou_text'    => array( 'orders', __( 'Order thank-you message', 'moc' ), 'text', __( 'First line of the order confirmation page.', 'moc' ) . ' ' . $inline ),
		'empty_cart_text'  => array( 'orders', __( 'Empty cart message', 'moc' ), 'text', __( 'Shown under “Your cart is currently empty”, above the best sellers.', 'moc' ) ),
		'contact_topics'   => array( 'forms', __( 'Contact form topics', 'moc' ), 'lines', __( 'One topic per line (1 to 12 topics, up to 60 characters each), in the order of the drop-down. The first one is preselected.', 'moc' ) ),
		'contact_reply'    => array( 'forms', __( 'Reply-time promise', 'moc' ), 'text', __( 'Shown under the contact form heading, after “Fields marked * are required.”', 'moc' ) ),
		'contact_success'  => array( 'forms', __( 'Contact form thank-you message', 'moc' ), 'text', __( 'Shown after a message has been sent.', 'moc' ) ),
		'newsletter_done'  => array( 'forms', __( 'Newsletter thank-you message', 'moc' ), 'text', __( 'Shown after a newsletter sign-up.', 'moc' ) ),
		'email'            => array( 'contact', __( 'Email', 'moc' ), 'email', __( 'Shown with [moc_email] (Contact page) and in the search engine data.', 'moc' ) ),
		'street'           => array( 'contact', __( 'Street address', 'moc' ), 'text', '' ),
		'city'             => array( 'contact', __( 'City', 'moc' ), 'text', '' ),
		'country'          => array( 'contact', __( 'Country code', 'moc' ), 'country', __( 'Two letters, e.g. VN. The full address is printed with [moc_address].', 'moc' ) ),
		'hours'            => array( 'contact', __( 'Opening hours', 'moc' ), 'text', __( 'Printed with [moc_hours].', 'moc' ) ),
		'footer_about'     => array( 'contact', __( 'Footer introduction', 'moc' ), 'textarea', __( 'Short paragraph under the logo in the footer. Links, bold and italic are allowed.', 'moc' ) ),
	);
}

/**
 * Register the option, sections and fields.
 *
 * @return void
 */
function moc_core_settings_init() {
	register_setting(
		'moc_site_settings',
		MOC_CORE_SETTINGS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'moc_core_sanitize_settings',
			'default'           => array(),
			'show_in_rest'      => false,
		)
	);

	$sections = array(
		'announce' => __( 'Announcement bar', 'moc' ),
		'orders'   => __( 'Orders', 'moc' ),
		'forms'    => __( 'Forms', 'moc' ),
		'contact'  => __( 'Contact and footer', 'moc' ),
	);
	foreach ( $sections as $id => $title ) {
		add_settings_section( 'moc_' . $id, $title, '__return_false', 'moc-settings' );
	}
	foreach ( moc_core_settings_fields() as $key => $field ) {
		add_settings_field(
			'moc_' . $key,
			$field[1],
			'moc_core_settings_field',
			'moc-settings',
			'moc_' . $field[0],
			array(
				'key'       => $key,
				'type'      => $field[2],
				'help'      => $field[3],
				'label_for' => 'moc-set-' . $key,
			)
		);
	}
}
add_action( 'admin_init', 'moc_core_settings_init' );

/**
 * Settings › Mộc Roastery.
 *
 * @return void
 */
function moc_core_settings_menu() {
	add_options_page(
		__( 'Mộc Roastery settings', 'moc' ),
		__( 'Mộc Roastery', 'moc' ),
		'manage_options',
		'moc-settings',
		'moc_core_settings_page'
	);
}
add_action( 'admin_menu', 'moc_core_settings_menu' );

/**
 * Print one field.
 *
 * @param array $args Field arguments.
 * @return void
 */
function moc_core_settings_field( $args ) {
	$key   = (string) $args['key'];
	$value = moc_core_setting( $key );
	$name  = MOC_CORE_SETTINGS_OPTION . '[' . $key . ']';
	$id    = 'moc-set-' . $key;
	$help  = (string) $args['help'];
	$desc  = '' !== $help ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '';

	switch ( $args['type'] ) {
		case 'checkbox':
			printf(
				'<input type="hidden" name="%1$s" value="0"><input type="checkbox" id="%2$s" name="%1$s" value="1" %3$s>',
				esc_attr( $name ),
				esc_attr( $id ),
				checked( ! empty( $value ), true, false )
			);
			break;
		case 'textarea':
		case 'lines':
			printf(
				'<textarea id="%1$s" name="%2$s" rows="%5$d" class="large-text"%4$s>%3$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( (string) $value ),
				$desc, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() above.
				'lines' === $args['type'] ? 5 : 3
			);
			break;
		default:
			$types = array(
				'url'     => 'url',
				'email'   => 'email',
				'country' => 'text',
				'text'    => 'text',
			);
			printf(
				'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="%5$s"%6$s%7$s>',
				esc_attr( isset( $types[ $args['type'] ] ) ? $types[ $args['type'] ] : 'text' ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( (string) $value ),
				'country' === $args['type'] ? 'small-text' : 'regular-text',
				'country' === $args['type'] ? ' maxlength="2"' : '',
				$desc // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() above.
			);
	}
	if ( '' !== $help ) {
		printf( '<p class="description" id="%1$s">%2$s</p>', esc_attr( $id . '-help' ), esc_html( $help ) );
	}
}

/**
 * Settings page.
 *
 * @return void
 */
function moc_core_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<p><?php esc_html_e( 'Business details used across the shop. The free shipping minimum comes from WooCommerce › Settings › Shipping › (zone) › Free shipping › Minimum order amount. Home page sections are blocks: edit Pages › Home (click any text to change it), or add them to any page from the “Mộc Roastery” block category.', 'moc' ); ?></p>
		<form action="options.php" method="post">
			<?php
			settings_fields( 'moc_site_settings' );
			do_settings_sections( 'moc-settings' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

/**
 * Sanitize the settings array: every field by its own type; unknown keys dropped; invalid values keep the
 * previous value and show an error.
 *
 * @param mixed $input Submitted value.
 * @return array<string, string|int>
 */
function moc_core_sanitize_settings( $input ) {
	$old = moc_core_settings();
	if ( ! is_array( $input ) ) {
		return array_intersect_key( $old, moc_core_settings_defaults() );
	}
	$clean = array();
	foreach ( moc_core_settings_fields() as $key => $field ) {
		// options.php has already unslashed the submitted array.
		$raw = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : '';
		switch ( $field[2] ) {
			case 'checkbox':
				$clean[ $key ] = '1' === $raw ? 1 : 0;
				break;
			case 'url':
				$clean[ $key ] = '' === trim( $raw ) ? '' : esc_url_raw( trim( $raw ), array( 'http', 'https' ) );
				if ( '' !== trim( $raw ) && '' === $clean[ $key ] ) {
					add_settings_error( MOC_CORE_SETTINGS_OPTION, 'moc-url', __( 'The announcement link is not a valid web address; the previous value was kept.', 'moc' ) );
					$clean[ $key ] = (string) $old[ $key ];
				}
				break;
			case 'email':
				$email = sanitize_email( $raw );
				if ( '' !== trim( $raw ) && ! is_email( $email ) ) {
					add_settings_error( MOC_CORE_SETTINGS_OPTION, 'moc-email', __( 'The email address is not valid; the previous value was kept.', 'moc' ) );
					$email = (string) $old[ $key ];
				}
				$clean[ $key ] = $email;
				break;
			case 'country':
				$code = strtoupper( preg_replace( '/[^A-Za-z]/', '', $raw ) );
				if ( '' !== $code && function_exists( 'WC' ) && WC()->countries && ! isset( WC()->countries->get_countries()[ $code ] ) ) {
					add_settings_error( MOC_CORE_SETTINGS_OPTION, 'moc-country', __( 'Unknown country code; the previous value was kept.', 'moc' ) );
					$code = (string) $old[ $key ];
				}
				$clean[ $key ] = substr( $code, 0, 2 );
				break;
			case 'lines':
				$lines = moc_core_settings_lines( $raw );
				if ( ! $lines || count( $lines ) > 12 ) {
					add_settings_error( MOC_CORE_SETTINGS_OPTION, 'moc-lines-' . $key, __( 'The contact form needs 1 to 12 topics, one per line; the previous list was kept.', 'moc' ) );
					$clean[ $key ] = (string) $old[ $key ];
					break;
				}
				$clean[ $key ] = implode( "\n", $lines );
				break;
			case 'textarea':
				$clean[ $key ] = trim(
					wp_kses(
						$raw,
						array(
							'a'      => array( 'href' => true ),
							'strong' => array(),
							'em'     => array(),
						)
					)
				);
				break;
			default:
				$clean[ $key ] = mb_substr( sanitize_text_field( $raw ), 0, 200 );
		}
	}
	return $clean;
}

/*
 * ------------------------------------------------------------------------------------------------
 * Page cache: changed business values must show at once, not after the cache expires.
 * ------------------------------------------------------------------------------------------------
 */

/**
 * Empty the WP Super Cache page cache (no-op without the plugin).
 *
 * @return void
 */
function moc_core_flush_page_cache() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}
add_action( 'add_option_' . MOC_CORE_SETTINGS_OPTION, 'moc_core_flush_page_cache' );
add_action( 'update_option_' . MOC_CORE_SETTINGS_OPTION, 'moc_core_flush_page_cache' );
