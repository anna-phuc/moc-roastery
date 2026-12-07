<?php
/**
 * Bot defence of the contact and newsletter forms (anti-bot audit 2026-12-07, BOT-01…05), ported from
 * the An Khang Dental reference (akd-core/includes/forms.php):
 *
 * - silent block: a request that looks automated (honeypot filled, time-stamp field missing or forged, sent
 *   less than 3 s after the page loaded, links in the name, too many links or odd characters in a text) gets
 *   exactly the answer of an accepted one (`moc_status=sent`, no reference). Nothing is stored or emailed;
 * - header checks: a line break (plain or URL-encoded `%0D` / `%0A`) in the name or the email, or an email that
 *   sanitize_email() would change, is a normal field error – the value is never "cleaned and accepted";
 * - block log: option `moc_core_form_blocked` (not autoloaded, newest first, at most MOC_CORE_BLOCK_LOG_SIZE
 *   entries). Each entry holds only the time, the form and the reason – never an IP address, a hash of one or
 *   anything the visitor typed. Shown read-only in Inquiries → Blocked submissions (manage_options).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Most entries kept in the block log.
 */
if ( ! defined( 'MOC_CORE_BLOCK_LOG_SIZE' ) ) {
	define( 'MOC_CORE_BLOCK_LOG_SIZE', 100 );
}

/**
 * One single-value POST field as sent (unslashed, at most 20,000 bytes), for the bot checks only: line breaks,
 * links and odd characters are looked for before a sanitizer removes them. Never stored, printed or emailed.
 *
 * @param string $key Field name.
 * @return string '' when missing or not a string.
 */
function moc_core_post_raw( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in moc_core_form_guard(); this only reads.
	if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- pattern checks only (see above).
	return substr( wp_unslash( $_POST[ $key ] ), 0, 20000 );
}

/**
 * Reasons a submission can be blocked, with an admin label.
 *
 * @return array<string,string>
 */
function moc_core_form_block_reasons() {
	return array(
		'honeypot'      => __( 'Hidden field filled (honeypot)', 'moc' ),
		'stamp-missing' => __( 'Time-stamp field missing from the request', 'moc' ),
		'stamp'         => __( 'Forged time stamp', 'moc' ),
		'too-fast'      => __( 'Sent too fast after the page loaded', 'moc' ),
		'links'         => __( 'Too many links, or a link in the name', 'moc' ),
		'characters'    => __( 'Unusual characters', 'moc' ),
		'header'        => __( 'Line break in the name or email (shown: field error)', 'moc' ),
		'nonce'         => __( 'Invalid security token (shown: session expired)', 'moc' ),
		'expired'       => __( 'Time stamp older than 2 hours (shown: session expired)', 'moc' ),
		'rate'          => __( 'Too many submissions from one connection (shown: try again later)', 'moc' ),
	);
}

/**
 * Add one entry to the block log (time, form, reason only; capped, not autoloaded).
 *
 * @param string $type   Form type.
 * @param string $reason Key of moc_core_form_block_reasons().
 * @return void
 */
function moc_core_form_log_block( $type, $reason ) {
	$log = get_option( 'moc_core_form_blocked', array() );
	$log = is_array( $log ) ? $log : array();

	array_unshift(
		$log,
		array(
			'time'   => time(),
			'form'   => sanitize_key( $type ),
			'reason' => sanitize_key( $reason ),
		)
	);
	update_option( 'moc_core_form_blocked', array_slice( $log, 0, MOC_CORE_BLOCK_LOG_SIZE ), false );

	/**
	 * Fires after a form submission was blocked (for a site's own monitoring).
	 *
	 * @param string $type   Form type.
	 * @param string $reason Reason key.
	 */
	do_action( 'moc_core_form_blocked', $type, $reason );
}

/**
 * Silent block: log the reason, then answer like an accepted submission (generic thank-you, no reference).
 *
 * @param string $type   Form type.
 * @param string $reason Key of moc_core_form_block_reasons().
 * @return never
 */
function moc_core_form_block( $type, $reason ) {
	moc_core_form_log_block( $type, $reason );
	moc_core_form_redirect_sent( $type );
}

/**
 * Number of links in a text: http(s)/ftp URLs, "www." addresses, HTML links and BBCode links.
 *
 * @param string $text Raw text.
 * @return int
 */
function moc_core_count_links( $text ) {
	$count = preg_match_all( '~(?:\b(?:https?|ftp)://|\bwww\.[a-z0-9-]|<a[\s>]|\[url\b|\[link\b)~i', (string) $text );
	return false === $count ? 0 : (int) $count;
}

/**
 * Whether a text holds characters a person does not type into a shop form: invalid UTF-8, control characters
 * (other than line breaks and tabs), private-use code points, stacks of 4+ combining marks ("Zalgo"), three or
 * more invisible format characters (zero-width space, BOM, direction marks… – one or two can come with a paste,
 * so they are let through; the soft hyphen and the emoji joiner never count), or – for 20+ visible characters –
 * fewer than 20 % letters (symbol/number noise). Accented and non-Latin letters and emoji are fine.
 *
 * @param string $text Raw text.
 * @return bool
 */
function moc_core_has_odd_characters( $text ) {
	$text = (string) $text;
	if ( '' === $text ) {
		return false;
	}
	if ( '' === wp_check_invalid_utf8( $text ) ) {
		return true;
	}
	if ( preg_match( '/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}]|\p{Co}|\p{Mn}{4,}/u', $text ) ) {
		return true;
	}
	$invisible = preg_match_all( '/[^\P{Cf}\x{00AD}\x{200D}]/u', $text );
	if ( false !== $invisible && $invisible >= 3 ) {
		return true;
	}

	$visible = preg_replace( '/\s+/u', '', $text );
	$total   = is_string( $visible ) ? moc_core_strlen( $visible ) : 0;
	if ( $total >= 20 ) {
		$letters = preg_match_all( '/\p{L}/u', $visible );
		if ( false !== $letters && $letters / $total < 0.2 ) {
			return true;
		}
	}

	return false;
}

/**
 * Content checks, after the guard and before validation; a spam-looking request is blocked silently:
 * - any link in a one-line field (a name with a URL);
 * - more than 2 links in a free-text field (people do paste one or two) – none at all when the request came
 *   without a time stamp (JavaScript off), because the time trap could not run for it;
 * - odd characters (moc_core_has_odd_characters()) in any of these fields.
 *
 * @param string   $type  Form type.
 * @param string[] $lines One-line fields (name).
 * @param string[] $texts Free-text fields (message).
 * @return void
 */
function moc_core_form_check_content( $type, $lines = array(), $texts = array() ) {
	$max_links = moc_core_form_no_js() ? 0 : max( 0, (int) apply_filters( 'moc_core_form_max_links', 2, $type ) );

	foreach ( (array) $lines as $key ) {
		$raw = moc_core_post_raw( $key );
		if ( moc_core_count_links( $raw ) > 0 ) {
			moc_core_form_block( $type, 'links' );
		}
		if ( moc_core_has_odd_characters( $raw ) ) {
			moc_core_form_block( $type, 'characters' );
		}
	}
	foreach ( (array) $texts as $key ) {
		$raw = moc_core_post_raw( $key );
		if ( moc_core_count_links( $raw ) > $max_links ) {
			moc_core_form_block( $type, 'links' );
		}
		if ( moc_core_has_odd_characters( $raw ) ) {
			moc_core_form_block( $type, 'characters' );
		}
	}
}

/**
 * Whether a raw value holds a line break, plain (CR, LF) or URL-encoded (%0D, %0A).
 *
 * @param string $raw Raw value.
 * @return bool
 */
function moc_core_has_line_break( $raw ) {
	return 1 === preg_match( '/[\r\n]|%0[ad]/i', (string) $raw );
}

/**
 * One-line fields that reach the email headers (name → subject, email → Reply-To) and hold a line break in
 * the raw request. Browsers never send one from a single-line input, so this is a crafted request; the
 * handler shows a normal field error (nothing is stored). Logged once as "header".
 *
 * @param string   $type   Form type.
 * @param string[] $fields Field names.
 * @return string[] Fields with a line break.
 */
function moc_core_form_header_fields( $type, $fields ) {
	$hit = array();
	foreach ( (array) $fields as $key ) {
		if ( moc_core_has_line_break( moc_core_post_raw( $key ) ) ) {
			$hit[] = $key;
		}
	}
	if ( $hit ) {
		moc_core_form_log_block( $type, 'header' );
	}

	return $hit;
}

/**
 * Whether a raw email is acceptable as typed: no control character or encoded line break, and unchanged by
 * sanitize_email() once the surrounding spaces are trimmed. A value that sanitizing would change is rejected,
 * never cleaned and accepted (BOT-03).
 *
 * @param string $raw Raw value from the request.
 * @return bool
 */
function moc_core_form_email_ok( $raw ) {
	$raw = (string) $raw;
	if ( preg_match( '/[\x00-\x1F\x7F]|%0[ad]/i', $raw ) ) {
		return false;
	}
	$raw   = trim( $raw );
	$clean = sanitize_email( $raw );

	return '' !== $clean && $clean === $raw && false !== is_email( $clean );
}

/*
 * Inquiries → Blocked submissions (read-only).
 */

/**
 * Register the admin page under the Inquiries menu.
 *
 * @return void
 */
function moc_core_blocked_log_menu() {
	add_submenu_page(
		'edit.php?post_type=moc_inquiry',
		__( 'Blocked submissions', 'moc' ),
		__( 'Blocked submissions', 'moc' ),
		'manage_options',
		'moc-blocked-submissions',
		'moc_core_blocked_log_render'
	);
}
add_action( 'admin_menu', 'moc_core_blocked_log_menu' );

/**
 * Render the block log: newest first, every value escaped.
 *
 * @return void
 */
function moc_core_blocked_log_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to view this page.', 'moc' ) );
	}

	$log     = get_option( 'moc_core_form_blocked', array() );
	$log     = is_array( $log ) ? $log : array();
	$reasons = moc_core_form_block_reasons();
	$forms   = array(
		'contact'    => __( 'Contact', 'moc' ),
		'newsletter' => __( 'Newsletter', 'moc' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Blocked submissions', 'moc' ); ?></h1>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of entries kept. */
					__( 'Form submissions that looked automated or broke a limit. Visitors saw the normal thank-you message (or the message named in the reason), and nothing was saved as an inquiry or emailed. Only the latest %d are kept; no IP address and nothing the visitor typed is stored.', 'moc' ),
					MOC_CORE_BLOCK_LOG_SIZE
				)
			);
			?>
		</p>
		<?php if ( ! $log ) : ?>
			<p><em><?php esc_html_e( 'Nothing blocked yet.', 'moc' ); ?></em></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Time', 'moc' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Form', 'moc' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Reason', 'moc' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $log as $entry ) :
						if ( ! is_array( $entry ) ) {
							continue;
						}
						$time   = isset( $entry['time'] ) ? (int) $entry['time'] : 0;
						$form   = isset( $entry['form'] ) && is_string( $entry['form'] ) ? $entry['form'] : '';
						$reason = isset( $entry['reason'] ) && is_string( $entry['reason'] ) ? $entry['reason'] : '';
						?>
						<tr>
							<td><?php echo esc_html( $time ? wp_date( 'Y-m-d H:i:s', $time ) : '' ); ?></td>
							<td><?php echo esc_html( isset( $forms[ $form ] ) ? $forms[ $form ] : $form ); ?></td>
							<td><?php echo esc_html( isset( $reasons[ $reason ] ) ? $reasons[ $reason ] : $reason ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
