<?php
/**
 * T20 – Newsletter sign-up: shortcode [moc_newsletter_form] (one-row form) + handler.
 * One `moc_inquiry` (type newsletter) per email address.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode output: label on top, email + button on one row of the same height, honest note, live status.
 *
 * @return string
 */
function moc_core_newsletter_shortcode() {
	$state = moc_core_form_state( 'newsletter' );
	$value = ( 'error' === $state['status'] && isset( $state['values']['email'] ) && is_scalar( $state['values']['email'] ) ) ? (string) $state['values']['email'] : '';
	$error = isset( $state['errors']['email'] ) ? (string) $state['errors']['email'] : '';

	$described = array( 'moc-nl-note' );
	if ( $error ) {
		array_unshift( $described, 'moc-nl-email-err' );
	}

	ob_start();
	?>
	<form class="moc-newsletter" id="moc-newsletter" action="<?php echo esc_url( moc_core_form_current_url() . '#moc-newsletter' ); ?>" method="post" novalidate>
		<?php moc_core_form_hidden_fields( 'newsletter' ); ?>
		<label class="label" for="moc-nl-email"><?php esc_html_e( 'Email address', 'moc' ); ?></label>
		<div class="inline-form">
			<input id="moc-nl-email" type="email" name="moc_email" value="<?php echo esc_attr( $value ); ?>" autocomplete="email" maxlength="100" placeholder="<?php esc_attr_e( 'you@example.com', 'moc' ); ?>" required aria-required="true" aria-describedby="<?php echo esc_attr( implode( ' ', $described ) ); ?>"<?php echo $error ? ' aria-invalid="true"' : ''; ?>>
			<button class="btn btn--primary" type="submit"><?php esc_html_e( 'Subscribe', 'moc' ); ?></button>
		</div>
		<?php
		if ( $error ) {
			echo moc_core_form_error_html( 'moc-nl-email-err', $error ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in moc_core_form_error_html().
		}
		?>
		<p class="note" id="moc-nl-note"><?php esc_html_e( 'We’ll only use your email to send the newsletter.', 'moc' ); ?></p>
		<?php moc_core_form_status( 'newsletter', $state, moc_core_setting_text( 'newsletter_done' ) ); ?>
	</form>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'moc_newsletter_form', 'moc_core_newsletter_shortcode' );

/**
 * Existing newsletter inquiry for an email address.
 *
 * @param string $email Lower-case email.
 * @return int Post ID or 0.
 */
function moc_core_find_subscriber( $email ) {
	$ids = get_posts(
		array(
			'post_type'        => 'moc_inquiry',
			'post_status'      => array( 'private', 'publish', 'draft', 'pending', 'trash' ),
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one lookup per accepted sign-up (after the rate limit) on the small private type; prevents duplicates.
			'meta_query'       => array(
				'relation' => 'AND',
				array(
					'key'   => 'moc_inquiry_type',
					'value' => 'newsletter',
				),
				array(
					'key'   => 'moc_email',
					'value' => $email,
				),
			),
		)
	);

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Handle a sign-up (called by moc_core_form_dispatch()).
 *
 * @return void
 */
function moc_core_newsletter_handle() {
	$raw    = trim( moc_core_post( 'moc_email' ) );
	$email  = strtolower( sanitize_email( $raw ) );
	$values = array( 'email' => $raw );

	if ( ! moc_core_form_guard( 'newsletter', $values ) ) {
		return;
	}

	if ( '' === $raw ) {
		moc_core_form_fail( 'newsletter', $values, array( 'email' => __( 'Please enter your email address.', 'moc' ) ) );
		return;
	}
	moc_core_form_header_fields( 'newsletter', array( 'moc_email' ) ); // Logs a line break; the check below rejects it (BOT-03).
	if ( ! is_email( $email ) || strtolower( $raw ) !== $email || moc_core_strlen( $raw ) > 100 || ! moc_core_form_email_ok( moc_core_post_raw( 'moc_email' ) ) ) {
		moc_core_form_fail( 'newsletter', $values, array( 'email' => __( 'Please enter a valid email address, like name@example.com.', 'moc' ) ) );
		return;
	}

	// Rate limit before the duplicate check, so a blocked visitor cannot probe who is on the list (RV-209).
	if ( moc_core_form_over_limit( 'newsletter' ) ) {
		moc_core_form_fail( 'newsletter', $values, array( '_form' => moc_core_form_message( 'limit' ) ) );
		return;
	}

	// Already on the list: same friendly answer, no second record, no second email.
	if ( moc_core_find_subscriber( $email ) ) {
		moc_core_rate_hit( 'newsletter' );
		moc_core_form_redirect_sent( 'newsletter' );
	}

	$id = moc_core_create_inquiry(
		'newsletter',
		/* translators: %s: email address. */
		sprintf( __( 'Subscriber %s', 'moc' ), $email ),
		array(
			'moc_email'   => $email,
			'moc_consent' => (string) time(),
		)
	);
	if ( ! $id ) {
		moc_core_form_fail( 'newsletter', $values, array( '_form' => __( 'Sorry, we could not save your sign-up. Please try again later.', 'moc' ) ) );
		return;
	}
	moc_core_rate_hit( 'newsletter' );

	moc_core_notify(
		'newsletter',
		__( 'New subscriber', 'moc' ),
		array(
			__( 'Email', 'moc' ) => $email,
			__( 'Admin', 'moc' ) => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	moc_core_form_redirect_sent( 'newsletter' );
}
