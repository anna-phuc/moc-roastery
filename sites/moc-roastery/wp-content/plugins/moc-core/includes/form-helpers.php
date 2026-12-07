<?php
/**
 * Shared form plumbing for the contact and newsletter forms (T18).
 *
 * Flow: a form posts back to the page it is on. moc_core_form_dispatch() (template_redirect, before any output)
 * runs the form's handler:
 *  1. moc_core_form_guard(): nonce → honeypot → HMAC-signed time stamp (forged, older than 2 hours, or sent in
 *     under 3 s). Nothing is written – no record, no transient, no counter – for a request that fails here (RV-202).
 *     The stamp is NOT printed in the HTML: pages come from WP Super Cache, where a printed value would be
 *     frozen (QC-LK-005). The field is printed empty and assets/js/form-stamp.js fills it from the uncached
 *     admin-ajax endpoint moc_core_ajax_stamp(). A form sent with an empty stamp (JavaScript off) is still
 *     accepted – honeypot, a no-link content check and rate limit apply – and the inquiry is flagged `moc_no_js`.
 *     Bot-looking requests (honeypot, stamp field missing or forged, too fast, links/odd characters) get the
 *     normal thank-you and only the block log notes them (includes/form-bot-guard.php, anti-bot audit 2026-12-07).
 *  2. Server-side validation. Errors are kept in memory only and the same page is rendered with the entered
 *     values and the messages (no transient holds form content).
 *  3. Rate limit (5 accepted submissions per 10 minutes per hashed visitor network and form; only a counter is
 *     stored) → one private `moc_inquiry` → email to the admin (wp_mail, caught locally) → counter + 1.
 *  4. Post/Redirect/Get: 303 to the same page with `moc_status=sent&moc_form=<type>#<anchor>`. The URL never
 *     carries entered data; the thank-you message is generic.
 * Every POST/GET value is type-checked before it is unslashed and sanitized (RV-201): arrays count as empty.
 *
 * Note: the form fields are prefixed (`moc_name`, `moc_email`…) because the request goes through the normal
 * WordPress query and unprefixed names such as `name` are public query vars.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Per form: page anchor (id of the form section) and DOM id prefix.
 *
 * @param string $type contact|newsletter.
 * @return array{anchor:string,prefix:string}
 */
function moc_core_form_config( $type ) {
	$forms = array(
		'contact'    => array(
			'anchor' => 'contact-form',
			'prefix' => 'moc-contact',
		),
		'newsletter' => array(
			'anchor' => 'moc-newsletter',
			'prefix' => 'moc-nl',
		),
	);

	return isset( $forms[ $type ] ) ? $forms[ $type ] : $forms['contact'];
}

/**
 * Form types with a handler (type => callable).
 *
 * @return array<string,callable>
 */
function moc_core_form_handlers() {
	return array(
		'contact'    => 'moc_core_contact_handle',
		'newsletter' => 'moc_core_newsletter_handle',
	);
}

/*
 * Keys and signatures.
 */

/**
 * Site secret for the HMAC signatures and hashed rate-limit keys: generated once, stored in the
 * non-autoloaded option `moc_core_form_key`, never printed.
 *
 * @return string
 */
function moc_core_form_key() {
	$key = get_option( 'moc_core_form_key' );
	if ( ! is_string( $key ) || strlen( $key ) < 32 ) {
		$key = wp_generate_password( 64, true, true );
		update_option( 'moc_core_form_key', $key, false );
	}
	return $key;
}

/**
 * Short HMAC-SHA256 signature.
 *
 * @param string $data Data to sign.
 * @return string 32 hex characters.
 */
function moc_core_hmac( $data ) {
	return substr( hash_hmac( 'sha256', $data, moc_core_form_key() ), 0, 32 );
}

/**
 * Lifetime of a time-trap stamp in seconds (QC-LK-005: about 2 hours).
 *
 * @return int
 */
function moc_core_form_stamp_ttl() {
	return 2 * HOUR_IN_SECONDS;
}

/**
 * Signed time stamp for the time trap: "<unix time>.<signature>". The form type is part of the signed data
 * (SEC-MOC-05), so a stamp issued for the newsletter cannot be replayed on the contact form and vice versa.
 *
 * @param string $type Form type (key of moc_core_form_handlers()).
 * @return string
 */
function moc_core_form_timestamp( $type ) {
	$now = time();
	return $now . '.' . moc_core_hmac( 'moc_ts|' . $type . '|' . $now );
}

/**
 * Whether the current submission came without a time stamp (JavaScript off or blocked). Set by
 * moc_core_form_guard(), read by moc_core_create_inquiry().
 *
 * @param bool|null $flag New value.
 * @return bool
 */
function moc_core_form_no_js( $flag = null ) {
	static $no_js = false;
	if ( null !== $flag ) {
		$no_js = (bool) $flag;
	}
	return $no_js;
}

/**
 * Uncached endpoint that hands out a stamp signed now (admin-ajax, GET, no input). Called by
 * assets/js/form-stamp.js after the page has loaded, so the 3-second trap counts from the visitor's page
 * view even when the HTML came from the page cache (QC-LK-005).
 *
 * @return void
 */
function moc_core_ajax_stamp() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WP Super Cache's own constant.
	}
	nocache_headers();
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
	$type = moc_core_get( 'type' );
	if ( ! isset( moc_core_form_handlers()[ $type ] ) ) {
		wp_send_json( array( 'ts' => '' ), 400 ); // Unknown form type (whitelist, SEC-MOC-05).
	}
	wp_send_json( array( 'ts' => moc_core_form_timestamp( $type ) ) );
}
add_action( 'wp_ajax_moc_core_stamp', 'moc_core_ajax_stamp' );
add_action( 'wp_ajax_nopriv_moc_core_stamp', 'moc_core_ajax_stamp' );

/**
 * Register the stamp script (enqueued by moc_core_form_hidden_fields() when a form is printed).
 *
 * @return void
 */
function moc_core_register_stamp_script() {
	wp_register_script(
		'moc-core-form-stamp',
		plugins_url( 'assets/js/form-stamp.js', MOC_CORE_FILE ),
		array(),
		MOC_CORE_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'moc_core_register_stamp_script' );

/*
 * Request helpers (type check first, then sanitize – RV-201).
 */

/**
 * One single-value POST field, unslashed and sanitized. Only a string is accepted: a missing field or an
 * array (`moc_name[]=x`) counts as empty.
 *
 * @param string   $key      Field name.
 * @param callable $sanitize Sanitizer (receives a string).
 * @return string
 */
function moc_core_post( $key, $sanitize = 'sanitize_text_field' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked in moc_core_form_guard(); this only reads.
	if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- see above; sanitized by $sanitize.
	return (string) call_user_func( $sanitize, wp_unslash( $_POST[ $key ] ) );
}

/**
 * Whether a POST field was sent with any content (a non-empty string, or any non-string value).
 * Used for the honeypot: a bot that fills it, even as `moc_website[]=x`, is caught.
 *
 * @param string $key Field name.
 * @return bool
 */
function moc_core_post_filled( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- presence check only.
	if ( ! isset( $_POST[ $key ] ) ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with ''.
	return ! is_string( $_POST[ $key ] ) || '' !== trim( wp_unslash( $_POST[ $key ] ) );
}

/**
 * One GET query arg as a sanitized string ('' when missing or not a string).
 *
 * @param string $key Query arg.
 * @return string
 */
function moc_core_get( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status args.
	if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
	return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
}

/**
 * Length of a string in characters.
 *
 * @param string $text Text.
 * @return int
 */
function moc_core_strlen( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
}

/**
 * Query args the forms add to the page URL.
 *
 * @return string[]
 */
function moc_core_form_query_keys() {
	return array( 'moc_status', 'moc_form' );
}

/**
 * URL of the page being shown (RV-206: built from the request WordPress resolved, not from the Host header),
 * without the forms' status args. Used as the form action and as the Post/Redirect/Get target.
 *
 * @return string
 */
function moc_core_form_current_url() {
	global $wp;

	$path = ( $wp instanceof WP && is_string( $wp->request ) && '' !== $wp->request ) ? user_trailingslashit( $wp->request ) : '/';
	return remove_query_arg( moc_core_form_query_keys(), home_url( $path ) );
}

/*
 * State of a form in this request.
 */

/**
 * Result of a submission handled in this request (set by the handler, read by the shortcode).
 *
 * @param string     $type   Form type.
 * @param array|null $result New result: array{status:string,values:array,errors:array}; null = read.
 * @return array|null
 */
function moc_core_form_result( $type, $result = null ) {
	static $results = array();

	if ( null !== $result ) {
		$results[ $type ] = $result;
	}
	return isset( $results[ $type ] ) ? $results[ $type ] : null;
}

/**
 * State of a form for rendering: errors + entered values after a failed POST in this request,
 * or "sent" after the redirect.
 *
 * @param string $type Form type.
 * @return array{status:string,values:array,errors:array}
 */
function moc_core_form_state( $type ) {
	$result = moc_core_form_result( $type );
	if ( is_array( $result ) ) {
		return $result;
	}

	$state = array(
		'status' => '',
		'values' => array(),
		'errors' => array(),
	);
	if ( sanitize_key( moc_core_get( 'moc_form' ) ) === $type && 'sent' === sanitize_key( moc_core_get( 'moc_status' ) ) ) {
		$state['status'] = 'sent';
	}
	return $state;
}

/**
 * Keep a failed submission in memory for this request: the page is rendered with the values and errors.
 * Nothing is stored (RV-202).
 *
 * @param string $type   Form type.
 * @param array  $values Entered (sanitized) values.
 * @param array  $errors Field => message ('_form' for the whole form).
 * @return false Always false, so a handler can `return moc_core_form_fail( … );`.
 */
function moc_core_form_fail( $type, $values, $errors ) {
	moc_core_form_result(
		$type,
		array(
			'status' => 'error',
			'values' => (array) $values,
			'errors' => (array) $errors,
		)
	);
	return false;
}

/**
 * Post/Redirect/Get after a successful submission (303 to the same page, generic status only).
 *
 * @param string $type Form type.
 * @return never
 */
function moc_core_form_redirect_sent( $type ) {
	$config = moc_core_form_config( $type );
	$url    = add_query_arg(
		array(
			'moc_status' => 'sent',
			'moc_form'   => $type,
		),
		moc_core_form_current_url()
	);
	wp_safe_redirect( $url . '#' . $config['anchor'], 303 );
	exit;
}

/**
 * Run the handler of a posted form, before the page is rendered.
 *
 * @return void
 */
function moc_core_form_dispatch() {
	$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
	if ( 'POST' !== $method ) {
		return;
	}
	$type     = sanitize_key( moc_core_post( 'moc_form' ) );
	$handlers = moc_core_form_handlers();
	if ( ! isset( $handlers[ $type ] ) || ! is_callable( $handlers[ $type ] ) ) {
		return;
	}

	nocache_headers();
	call_user_func( $handlers[ $type ] );
}
add_action( 'template_redirect', 'moc_core_form_dispatch', 1 );

/*
 * Guard, rate limit, mail.
 */

/**
 * Whole-form messages.
 *
 * @param string $code expired|limit|save.
 * @return string
 */
function moc_core_form_message( $code ) {
	$messages = array(
		'expired' => __( 'Your session has expired. Please check your details and send the form again.', 'moc' ),
		'limit'   => __( 'Too many messages from your connection. Please wait ten minutes and try again.', 'moc' ),
		'save'    => __( 'Sorry, your message could not be saved. Please try again later.', 'moc' ),
	);
	return isset( $messages[ $code ] ) ? $messages[ $code ] : $messages['expired'];
}

/**
 * Checks shared by every handler, in this order. Returns false when the request must stop. Bot-looking requests
 * are blocked silently (redirect as if sent) and noted in the block log (includes/form-bot-guard.php, anti-bot
 * audit 2026-12-07); nothing else is stored:
 * - bad/expired nonce, or a time stamp older than 2 hours → error shown, nothing stored;
 * - honeypot filled → silent block;
 * - time-stamp field missing from the request (BOT-04) → silent block: every form prints the field, empty, so
 *   only a hand-made request leaves it out (a browser without JavaScript still sends it, empty);
 * - forged time stamp → silent block;
 * - sent in under 3 seconds after the stamp was issued → silent block (BOT-05: no message revealing the threshold);
 * - empty stamp (JavaScript off or the stamp request failed) → accepted like the An Khang Dental reference and
 *   flagged `moc_no_js` (QC-LK-005): honeypot, the stricter content check (no link at all) and the rate limit apply.
 *
 * @param string $type   Form type.
 * @param array  $values Sanitized values (shown again on error).
 * @return bool True when the request may go on.
 */
function moc_core_form_guard( $type, $values ) {
	moc_core_form_no_js( false );

	if ( ! wp_verify_nonce( moc_core_post( '_moc_nonce' ), 'moc_core_form_' . $type ) ) {
		moc_core_form_log_block( $type, 'nonce' );
		return moc_core_form_fail( $type, $values, array( '_form' => moc_core_form_message( 'expired' ) ) );
	}

	if ( moc_core_post_filled( 'moc_website' ) ) {
		moc_core_form_block( $type, 'honeypot' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked above; presence/type check only.
	if ( ! isset( $_POST['moc_ts'] ) ) {
		moc_core_form_block( $type, 'stamp-missing' );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
	if ( ! is_string( $_POST['moc_ts'] ) ) {
		moc_core_form_block( $type, 'stamp' );
	}

	$stamp = moc_core_post( 'moc_ts' );
	if ( '' === $stamp ) {
		// Empty stamp: JavaScript off or blocked. Accept (honeypot passed; content check and rate limit still apply) and flag.
		moc_core_form_no_js( true );
		return true;
	}

	$parts = explode( '.', $stamp, 2 );
	$time  = preg_match( '/^\d{1,12}$/', $parts[0] ) ? (int) $parts[0] : 0;
	$sig   = isset( $parts[1] ) ? $parts[1] : '';
	if ( ! $time || ! hash_equals( moc_core_hmac( 'moc_ts|' . $type . '|' . $time ), $sig ) ) {
		moc_core_form_block( $type, 'stamp' );
	}
	if ( time() - $time > moc_core_form_stamp_ttl() ) {
		moc_core_form_log_block( $type, 'expired' );
		return moc_core_form_fail( $type, $values, array( '_form' => moc_core_form_message( 'expired' ) ) );
	}
	if ( time() - $time < 3 ) {
		moc_core_form_block( $type, 'too-fast' );
	}

	return true;
}

/**
 * Whether the visitor reached the accepted-submission limit of a form; logs "rate" when yes.
 *
 * @param string $type Form type.
 * @return bool
 */
function moc_core_form_over_limit( $type ) {
	if ( ! moc_core_rate_limited( $type ) ) {
		return false;
	}
	moc_core_form_log_block( $type, 'rate' );
	return true;
}

/**
 * Visitor IP used for the limit: REMOTE_ADDR only by default (forwarded headers can be forged). Behind a
 * trusted proxy, return the real client IP through the `moc_core_form_client_ip` filter (RV-205).
 *
 * @return string Valid IP or ''.
 */
function moc_core_client_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip     = apply_filters( 'moc_core_form_client_ip', $remote );

	return is_string( $ip ) && filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Part of the IP that the limit counts: a whole IPv4 address, or the /64 network of an IPv6 address
 * (IPv4-mapped IPv6 addresses count as IPv4).
 *
 * @param string $ip Valid IP or ''.
 * @return string
 */
function moc_core_client_network( $ip ) {
	if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return $ip;
	}
	$packed = inet_pton( $ip );
	if ( false === $packed || 16 !== strlen( $packed ) ) {
		return $ip;
	}
	if ( str_repeat( "\0", 10 ) . "\xff\xff" === substr( $packed, 0, 12 ) ) {
		return (string) inet_ntop( substr( $packed, 12 ) );
	}
	return inet_ntop( substr( $packed, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
}

/**
 * Transient name of a visitor's counter for one form: keyed hash of the visitor network (the IP is never stored).
 *
 * @param string $type Form type.
 * @return string
 */
function moc_core_rate_key( $type ) {
	return 'moc_rl_' . substr( hash_hmac( 'sha256', $type . '|' . moc_core_client_network( moc_core_client_ip() ), moc_core_form_key() ), 0, 32 );
}

/**
 * Whether the visitor reached the limit of accepted submissions for a form (default 5 per 10 minutes,
 * filter `moc_core_form_rate_limit`).
 *
 * @param string $type Form type.
 * @return bool
 */
function moc_core_rate_limited( $type ) {
	$max  = (int) apply_filters( 'moc_core_form_rate_limit', 5, $type );
	$data = get_transient( moc_core_rate_key( $type ) );

	return is_array( $data ) && isset( $data['count'] ) && (int) $data['count'] >= $max;
}

/**
 * Count one accepted submission (the transient holds only a counter and its window start).
 *
 * @param string $type Form type.
 * @return void
 */
function moc_core_rate_hit( $type ) {
	$key    = moc_core_rate_key( $type );
	$window = 10 * MINUTE_IN_SECONDS;
	$now    = time();
	$data   = get_transient( $key );

	if ( ! is_array( $data ) || ! isset( $data['count'], $data['start'] ) || $now - (int) $data['start'] >= $window ) {
		$data = array(
			'count' => 0,
			'start' => $now,
		);
	}
	$data = array(
		'count' => (int) $data['count'] + 1,
		'start' => (int) $data['start'],
	);
	set_transient( $key, $data, max( 1, $window - ( $now - $data['start'] ) ) );
}

/**
 * Email the site owner about a new inquiry (wp_mail; in local development it is written to runtime/mail,
 * nothing is sent; SMTP is never configured here).
 *
 * @param string $type     Form type (passed to the recipient filter).
 * @param string $subject  Subject without the site prefix.
 * @param array  $lines    Label => value lines of the body.
 * @param string $reply_to Sender email for Reply-To.
 * @return bool
 */
function moc_core_notify( $type, $subject, $lines, $reply_to = '' ) {
	$to = (string) apply_filters( 'moc_core_form_recipient', get_option( 'admin_email' ), $type );
	if ( ! is_email( $to ) ) {
		return false;
	}

	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$subject = sprintf( '[%s] %s', $site, wp_specialchars_decode( $subject, ENT_QUOTES ) );

	$body = '';
	foreach ( $lines as $label => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		$body .= $label . ': ' . $value . "\n";
	}
	/* translators: %s: site URL. */
	$body .= "\n-- \n" . sprintf( __( 'Sent by the form on %s', 'moc' ), home_url( '/' ) ) . "\n";

	$headers  = array( 'Content-Type: text/plain; charset=UTF-8' );
	$reply_to = sanitize_email( $reply_to );
	if ( $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}

	// "wordpress@localhost" is not a valid address on a dot-less host: fall back to the admin address and site name.
	$from = static function ( $address ) {
		return is_email( $address ) ? $address : (string) get_option( 'admin_email' );
	};
	$name = static function ( $label ) use ( $site ) {
		return 'WordPress' === $label ? $site : $label;
	};
	add_filter( 'wp_mail_from', $from );
	add_filter( 'wp_mail_from_name', $name );
	$sent = wp_mail( $to, $subject, $body, $headers );
	remove_filter( 'wp_mail_from', $from );
	remove_filter( 'wp_mail_from_name', $name );

	return $sent;
}

/*
 * Rendering helpers.
 */

/**
 * Hidden fields of every form: type, nonce, time trap and honeypot.
 *
 * @param string $type Form type.
 * @return void
 */
function moc_core_form_hidden_fields( $type ) {
	$config = moc_core_form_config( $type );

	printf( '<input type="hidden" name="moc_form" value="%s">', esc_attr( $type ) );
	wp_nonce_field( 'moc_core_form_' . $type, '_moc_nonce', false );
	// Empty on purpose (QC-LK-005): form-stamp.js fills it from an uncached endpoint after the page has loaded.
	// The endpoint signs the form type into the stamp (SEC-MOC-05).
	$stamp_url = add_query_arg(
		array(
			'action' => 'moc_core_stamp',
			'type'   => $type,
		),
		admin_url( 'admin-ajax.php' )
	);
	if ( function_exists( 'wpp_is_static_export' ) && wpp_is_static_export() ) {
		// Static copy (no admin-ajax there): no endpoint URL and no script, so no 404 in the console.
		echo '<input type="hidden" name="moc_ts" value="">';
		moc_core_static_demo_mark( $type ); // Demo templates for this form go into the footer (includes/static-demo.php).
	} else {
		printf( '<input type="hidden" name="moc_ts" value="" data-moc-stamp="%s">', esc_url( $stamp_url ) );
		wp_enqueue_script( 'moc-core-form-stamp' );
	}

	// Honeypot: hidden from people and screen readers, out of the tab order.
	printf(
		'<div class="hp" aria-hidden="true" style="position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%%);white-space:nowrap"><label for="%1$s-website">%2$s</label><input type="text" id="%1$s-website" name="moc_website" value="" tabindex="-1" autocomplete="off" style="opacity:0"></div>',
		esc_attr( $config['prefix'] ),
		esc_html__( 'Leave this field empty', 'moc' )
	);
}

/**
 * Live region of a form: success text, or the error summary.
 *
 * @param string $type    Form type.
 * @param array  $state   From moc_core_form_state().
 * @param string $success Success message (plain text).
 * @return void
 */
function moc_core_form_status( $type, $state, $success ) {
	$config  = moc_core_form_config( $type );
	$message = '';
	$class   = 'form-status';
	$icon    = '';

	if ( 'sent' === $state['status'] ) {
		$message = $success;
		$class  .= ' form-status--ok';
		$icon    = 'check';
	} elseif ( 'error' === $state['status'] ) {
		$message = isset( $state['errors']['_form'] ) ? $state['errors']['_form'] : __( 'Please check the fields marked below and try again.', 'moc' );
		$class  .= ' form-status--err';
		$icon    = 'alert';
	}

	printf(
		'<div id="%1$s-status" class="%2$s" role="status" aria-live="polite"%3$s>%4$s%5$s</div>',
		esc_attr( $config['prefix'] ),
		esc_attr( $class ),
		'' === $message ? ' hidden' : '',
		$icon ? '<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-' . esc_attr( $icon ) . '"></use></svg>' : '',
		'' === $message ? '' : '<span>' . esc_html( $message ) . '</span>'
	);
}

/**
 * Attributes array → HTML (escaped). `true` prints a boolean attribute.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function moc_core_attr_html( $attrs ) {
	$html = '';
	foreach ( $attrs as $key => $val ) {
		if ( false === $val || null === $val ) {
			continue;
		}
		$html .= true === $val ? ' ' . esc_attr( $key ) : sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( (string) $val ) );
	}
	return $html;
}

/**
 * One labelled field with its hint and error (linked with aria-describedby).
 *
 * @param array $args {
 *     Field settings.
 *
 *     @type string $form     Form type.
 *     @type string $name     Field name (POST key).
 *     @type string $label    Visible label (for checkboxes: limited HTML, links only).
 *     @type string $type     text|email|select|textarea|checkbox|date (select/date: themed control on
 *                            desktop, see form-controls.php; date rules go in $attrs).
 *     @type bool   $required Required.
 *     @type string $value    Current value.
 *     @type string $error    Error message.
 *     @type string $hint     Hint under the label.
 *     @type array  $attrs    Extra attributes.
 *     @type array  $options  Select options value => label.
 *     @type string $class    Extra wrapper class.
 * }
 * @return void
 */
function moc_core_form_field( $args ) {
	$args   = wp_parse_args(
		$args,
		array(
			'form'     => 'contact',
			'name'     => '',
			'label'    => '',
			'type'     => 'text',
			'required' => false,
			'value'    => '',
			'error'    => '',
			'hint'     => '',
			'attrs'    => array(),
			'options'  => array(),
			'class'    => '',
		)
	);
	$config = moc_core_form_config( $args['form'] );
	$id     = $config['prefix'] . '-' . str_replace( '_', '-', preg_replace( '/^moc_/', '', $args['name'] ) );

	$described = array();
	if ( $args['hint'] ) {
		$described[] = $id . '-hint';
	}
	if ( $args['error'] ) {
		$described[] = $id . '-err';
	}

	$attrs = (array) $args['attrs'];
	if ( $args['required'] ) {
		$attrs['required']      = true;
		$attrs['aria-required'] = 'true';
	}
	if ( $args['error'] ) {
		$attrs['aria-invalid'] = 'true';
	}
	if ( $described ) {
		$attrs['aria-describedby'] = implode( ' ', $described );
	}
	$attr_html = moc_core_attr_html( $attrs );

	// Themed select / date picker on desktop (progressive enhancement, see moc_core_register_form_controls()).
	if ( in_array( $args['type'], array( 'select', 'date' ), true ) && function_exists( 'moc_core_form_controls_enqueue' ) ) {
		moc_core_form_controls_enqueue();
	}

	$req = $args['required'] ? ' <span class="req" aria-hidden="true">*</span>' : '';

	$wrap = trim( 'field ' . ( 'checkbox' === $args['type'] ? 'field--check ' : '' ) . ( $args['error'] ? 'field--error ' : '' ) . $args['class'] );
	echo '<div class="' . esc_attr( $wrap ) . '">';

	if ( 'checkbox' === $args['type'] ) {
		printf(
			'<div class="check"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s><label for="%1$s">%5$s%6$s</label></div>',
			esc_attr( $id ),
			esc_attr( $args['name'] ),
			checked( '' !== (string) $args['value'], true, false ),
			$attr_html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() in moc_core_attr_html().
			wp_kses( $args['label'], array( 'a' => array( 'href' => true ) ) ),
			$req // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
		);
	} else {
		printf( '<label for="%1$s">%2$s%3$s</label>', esc_attr( $id ), esc_html( $args['label'] ), $req ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $req is static markup.
		if ( $args['hint'] ) {
			printf( '<p class="hint" id="%s">%s</p>', esc_attr( $id . '-hint' ), esc_html( $args['hint'] ) );
		}
		if ( 'textarea' === $args['type'] ) {
			printf( '<textarea id="%1$s" name="%2$s"%3$s>%4$s</textarea>', esc_attr( $id ), esc_attr( $args['name'] ), $attr_html, esc_textarea( (string) $args['value'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in moc_core_attr_html().
		} elseif ( 'select' === $args['type'] ) {
			printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $args['name'] ), $attr_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in moc_core_attr_html().
			foreach ( $args['options'] as $val => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $val ), selected( (string) $args['value'], (string) $val, false ), esc_html( $label ) );
			}
			echo '</select>';
		} else {
			printf(
				'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s>',
				esc_attr( $args['type'] ),
				esc_attr( $id ),
				esc_attr( $args['name'] ),
				esc_attr( (string) $args['value'] ),
				$attr_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in moc_core_attr_html().
			);
		}
	}

	if ( $args['error'] ) {
		echo moc_core_form_error_html( $id . '-err', $args['error'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in moc_core_form_error_html().
	}
	echo '</div>';
}

/**
 * Error line under a field (also the template of the static demo, includes/static-demo.php).
 *
 * @param string $id      Element id (field id + "-err").
 * @param string $message Error message (plain text).
 * @return string HTML.
 */
function moc_core_form_error_html( $id, $message ) {
	return sprintf(
		'<p class="error-msg" id="%1$s"><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-alert"></use></svg>%2$s</p>',
		esc_attr( $id ),
		esc_html( $message )
	);
}

/**
 * Consent label with a link to the Privacy Policy (limited HTML: links only).
 *
 * @param string $before Text before the link.
 * @param string $after  Text after the link.
 * @return string
 */
function moc_core_consent_label( $before, $after ) {
	$privacy = get_privacy_policy_url();
	$link    = $privacy ? '<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy Policy', 'moc' ) . '</a>' : esc_html__( 'Privacy Policy', 'moc' );

	return esc_html( $before ) . ' ' . $link . ' ' . esc_html( $after );
}
