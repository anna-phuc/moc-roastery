<?php
/**
 * T19 – Contact form: shortcode [moc_contact_form] + handler (see form-helpers.php for the flow).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Topic choices: Settings › Mộc Roastery › Contact form topics (one per line, BE-MOC-14), key => label.
 * Keys come from the labels (sanitize_title), so a posted value is only accepted when it matches a listed topic.
 *
 * @return array<string,string>
 */
function moc_core_contact_topics() {
	$lines  = moc_core_settings_lines( (string) moc_core_setting( 'contact_topics' ) );
	$lines  = $lines ? $lines : moc_core_settings_lines( (string) moc_core_settings_defaults()['contact_topics'] );
	$topics = array();
	foreach ( $lines as $i => $label ) {
		$key = substr( sanitize_key( sanitize_title( $label ) ), 0, 40 );
		$key = '' === $key || isset( $topics[ $key ] ) ? 'topic-' . ( $i + 1 ) : $key;

		$topics[ $key ] = $label;
	}
	return $topics;
}

/**
 * Shortcode output.
 *
 * @return string
 */
function moc_core_contact_shortcode() {
	$state  = moc_core_form_state( 'contact' );
	$values = 'error' === $state['status'] ? $state['values'] : array();
	$errors = $state['errors'];
	$val    = static function ( $key, $fallback = '' ) use ( $values ) {
		return isset( $values[ $key ] ) && is_scalar( $values[ $key ] ) ? (string) $values[ $key ] : $fallback;
	};
	$err    = static function ( $key ) use ( $errors ) {
		return isset( $errors[ $key ] ) ? (string) $errors[ $key ] : '';
	};

	ob_start();
	?>
	<section class="moc-contact card" id="contact-form" aria-labelledby="moc-contact-h">
		<h2 id="moc-contact-h"><?php esc_html_e( 'Send us a message', 'moc' ); ?></h2>
		<p class="muted"><?php echo esc_html( trim( __( 'Fields marked * are required.', 'moc' ) . ' ' . moc_core_setting_text( 'contact_reply' ) ) ); ?></p>
		<?php moc_core_contact_status( $state ); ?>
		<form class="moc-form" id="moc-contact-form" action="<?php echo esc_url( moc_core_form_current_url() . '#contact-form' ); ?>" method="post" novalidate>
			<?php moc_core_form_hidden_fields( 'contact' ); ?>
			<div class="form-grid form-grid--2">
				<?php
				moc_core_form_field(
					array(
						'form'     => 'contact',
						'name'     => 'moc_name',
						'label'    => __( 'Name', 'moc' ),
						'required' => true,
						'value'    => $val( 'name' ),
						'error'    => $err( 'name' ),
						'attrs'    => array(
							'autocomplete' => 'name',
							'minlength'    => 2,
							'maxlength'    => 80,
						),
					)
				);
				moc_core_form_field(
					array(
						'form'     => 'contact',
						'name'     => 'moc_email',
						'label'    => __( 'Email', 'moc' ),
						'type'     => 'email',
						'required' => true,
						'value'    => $val( 'email' ),
						'error'    => $err( 'email' ),
						'attrs'    => array(
							'autocomplete' => 'email',
							'maxlength'    => 100,
						),
					)
				);
				?>
			</div>
			<?php
			moc_core_form_field(
				array(
					'form'    => 'contact',
					'name'    => 'moc_topic',
					'label'   => __( 'Topic', 'moc' ),
					'type'    => 'select',
					'value'   => $val( 'topic', (string) array_key_first( moc_core_contact_topics() ) ),
					'options' => moc_core_contact_topics(),
				)
			);
			moc_core_form_field(
				array(
					'form'     => 'contact',
					'name'     => 'moc_message',
					'label'    => __( 'Message', 'moc' ),
					'type'     => 'textarea',
					'required' => true,
					'value'    => $val( 'message' ),
					'error'    => $err( 'message' ),
					'hint'     => __( '20 to 2,000 characters. For an order, please add the order number.', 'moc' ),
					'attrs'    => array(
						'minlength' => 20,
						'maxlength' => 2000,
						'rows'      => 6,
					),
				)
			);
			moc_core_form_field(
				array(
					'form'     => 'contact',
					'name'     => 'moc_consent',
					'label'    => moc_core_consent_label( __( 'I agree to the', 'moc' ), __( 'and that you may store my message to reply to me.', 'moc' ) ),
					'type'     => 'checkbox',
					'required' => true,
					'value'    => $val( 'consent' ),
					'error'    => $err( 'consent' ),
				)
			);
			?>
			<button class="btn btn--primary" type="submit"><?php esc_html_e( 'Send message', 'moc' ); ?></button>
		</form>
	</section>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'moc_contact_form', 'moc_core_contact_shortcode' );

/**
 * Status region of the contact form.
 *
 * @param array $state Form state.
 * @return void
 */
function moc_core_contact_status( $state ) {
	moc_core_form_status( 'contact', $state, moc_core_setting_text( 'contact_success' ) );
}

/**
 * Validate a contact submission.
 *
 * @param array    $values      Sanitized values.
 * @param string   $raw_email   Email as typed (to tell "invalid" from "changed by sanitizing").
 * @param string[] $line_breaks Raw fields that hold a line break (moc_core_form_header_fields()).
 * @return array<string,string> Field => message.
 */
function moc_core_contact_validate( $values, $raw_email, $line_breaks = array() ) {
	$errors = array();

	$len = moc_core_strlen( $values['name'] );
	if ( 0 === $len ) {
		$errors['name'] = __( 'Please enter your name.', 'moc' );
	} elseif ( in_array( 'moc_name', (array) $line_breaks, true ) ) {
		$errors['name'] = __( 'Please enter your name on one line.', 'moc' );
	} elseif ( $len < 2 || $len > 80 ) {
		$errors['name'] = __( 'Your name should be between 2 and 80 characters.', 'moc' );
	}

	// The email must be valid exactly as typed: one that sanitizing would change (line break, %0A…) is rejected (BOT-03).
	if ( '' === $raw_email ) {
		$errors['email'] = __( 'Please enter your email address.', 'moc' );
	} elseif ( ! is_email( $values['email'] ) || strtolower( $values['email'] ) !== strtolower( $raw_email ) || moc_core_strlen( $raw_email ) > 100 || ! moc_core_form_email_ok( moc_core_post_raw( 'moc_email' ) ) ) {
		$errors['email'] = __( 'Please enter a valid email address, like name@example.com.', 'moc' );
	}

	$len = moc_core_strlen( $values['message'] );
	if ( 0 === $len ) {
		$errors['message'] = __( 'Please write a message.', 'moc' );
	} elseif ( $len < 20 ) {
		$errors['message'] = __( 'Your message is a little short – please use at least 20 characters.', 'moc' );
	} elseif ( $len > 2000 ) {
		$errors['message'] = __( 'Your message is too long – please keep it under 2,000 characters.', 'moc' );
	}

	if ( '1' !== $values['consent'] ) {
		$errors['consent'] = __( 'Please agree to the Privacy Policy so we can store your message.', 'moc' );
	}

	return $errors;
}

/**
 * Handle a contact submission (called by moc_core_form_dispatch()).
 *
 * @return void
 */
function moc_core_contact_handle() {
	$topics    = moc_core_contact_topics();
	$raw_email = trim( moc_core_post( 'moc_email' ) );
	$values    = array(
		'name'    => trim( moc_core_post( 'moc_name' ) ),
		'email'   => trim( sanitize_email( $raw_email ) ),
		'topic'   => moc_core_post( 'moc_topic', 'sanitize_key' ),
		'message' => trim( moc_core_post( 'moc_message', 'sanitize_textarea_field' ) ),
		'consent' => '1' === moc_core_post( 'moc_consent' ) ? '1' : '',
	);
	if ( ! isset( $topics[ $values['topic'] ] ) ) {
		// Unknown topic (list changed meanwhile, or a forged value): the last topic of the list ("Other").
		$values['topic'] = (string) array_key_last( $topics );
	}
	// Values shown again in the form (email as typed, so the visitor can correct it).
	$shown = array_merge( $values, array( 'email' => $raw_email ) );

	if ( ! moc_core_form_guard( 'contact', $shown ) ) {
		return;
	}

	moc_core_form_check_content( 'contact', array( 'moc_name' ), array( 'moc_message' ) );

	$errors = moc_core_contact_validate( $values, $raw_email, moc_core_form_header_fields( 'contact', array( 'moc_name', 'moc_email' ) ) );
	if ( $errors ) {
		moc_core_form_fail( 'contact', $shown, $errors );
		return;
	}

	if ( moc_core_form_over_limit( 'contact' ) ) {
		moc_core_form_fail( 'contact', $shown, array( '_form' => moc_core_form_message( 'limit' ) ) );
		return;
	}

	$id = moc_core_create_inquiry(
		'contact',
		/* translators: %s: sender name. */
		sprintf( __( 'Contact message from %s', 'moc' ), $values['name'] ),
		array(
			'moc_name'    => $values['name'],
			'moc_email'   => $values['email'],
			'moc_topic'   => $topics[ $values['topic'] ],
			'moc_message' => $values['message'],
			'moc_consent' => (string) time(),
		)
	);
	if ( ! $id ) {
		moc_core_form_fail( 'contact', $shown, array( '_form' => moc_core_form_message( 'save' ) ) );
		return;
	}
	moc_core_rate_hit( 'contact' );

	moc_core_notify(
		'contact',
		/* translators: %s: sender name. */
		sprintf( __( 'New contact message from %s', 'moc' ), $values['name'] ),
		array(
			__( 'Name', 'moc' )    => $values['name'],
			__( 'Email', 'moc' )   => $values['email'],
			__( 'Topic', 'moc' )   => $topics[ $values['topic'] ],
			__( 'Message', 'moc' ) => "\n" . $values['message'] . "\n",
			__( 'Admin', 'moc' )   => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$values['email']
	);

	moc_core_form_redirect_sent( 'contact' );
}
