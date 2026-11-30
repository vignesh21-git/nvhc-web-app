<?php
/**
 * [nvhc_contact_form] General enquiry form for the demo (one-week demo plan: validation + confirmation).
 *
 * Privacy controls (RFP 15, 21; base scope assumes no PHI):
 * - no health-related fields; topics exclude clinical questions;
 * - the message is screened for likely health or identity details (dates of birth, SSNs,
 *   record numbers, clinical words) and rejected with guidance before anything is processed;
 * - DEMO: a valid submission is neither sent nor stored nor logged. The confirmation says so.
 * Works without JavaScript: POST to the same page, server-side validation, error summary.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

const NVHC_CONTACT_MAX = 1000;

/** Allowed topics (value => label). Non-clinical only. */
function nvhc_core_contact_topics() {
	return array(
		'general'  => __( 'General question', 'nvhc-core' ),
		'website'  => __( 'Website feedback', 'nvhc-core' ),
		'giving'   => __( 'Donations and giving', 'nvhc-core' ),
		'media'    => __( 'Media or partnership enquiry', 'nvhc-core' ),
		'careers'  => __( 'Careers', 'nvhc-core' ),
	);
}

/**
 * Likely health or identity details in free text. Returns a reason or ''.
 * Deliberately conservative: false positives only ask the visitor to rephrase.
 */
function nvhc_core_contact_phi_reason( $text ) {
	$checks = array(
		'/\b\d{3}-?\d{2}-?\d{4}\b/'                                                   => __( 'a Social Security number', 'nvhc-core' ),
		'/\b\d{1,2}[\/\-.]\d{1,2}[\/\-.](19|20)?\d{2}\b/'                             => __( 'a date (such as a date of birth)', 'nvhc-core' ),
		'/\b(date of birth|dob|birth ?date|medical record|mrn|patient id|insurance (id|member|number))\b/i' => __( 'identity or record details', 'nvhc-core' ),
		'/\b(diagnos\w*|prescri\w*|medication\w*|symptom\w*|test results?|lab results?|pregnan\w*|hiv|std|sti|depress\w*|overdose)\b/i' => __( 'health information', 'nvhc-core' ),
	);
	foreach ( $checks as $pattern => $reason ) {
		if ( preg_match( $pattern, $text ) ) {
			return $reason;
		}
	}
	return '';
}

/**
 * Validate a submission.
 *
 * @return array{values: array, errors: array} errors: field => message.
 */
function nvhc_core_contact_validate( array $raw ) {
	$v = array(
		'name'    => sanitize_text_field( wp_unslash( $raw['nvhc_name'] ?? '' ) ),
		'email'   => sanitize_email( wp_unslash( $raw['nvhc_email'] ?? '' ) ),
		'topic'   => sanitize_key( wp_unslash( $raw['nvhc_topic'] ?? '' ) ),
		'message' => sanitize_textarea_field( wp_unslash( $raw['nvhc_message'] ?? '' ) ),
		'ack'     => ! empty( $raw['nvhc_ack'] ),
	);
	$e = array();
	if ( '' === $v['name'] ) {
		$e['name'] = __( 'Enter your name.', 'nvhc-core' );
	} elseif ( mb_strlen( $v['name'] ) > 80 ) {
		$e['name'] = __( 'Name must be 80 characters or fewer.', 'nvhc-core' );
	}
	if ( '' === trim( (string) ( $raw['nvhc_email'] ?? '' ) ) ) {
		$e['email'] = __( 'Enter your email address.', 'nvhc-core' );
	} elseif ( ! is_email( $v['email'] ) ) {
		$e['email'] = __( 'Enter an email address in the format name@example.com.', 'nvhc-core' );
	}
	if ( ! isset( nvhc_core_contact_topics()[ $v['topic'] ] ) ) {
		$e['topic'] = __( 'Choose a topic.', 'nvhc-core' );
	}
	if ( '' === $v['message'] ) {
		$e['message'] = __( 'Enter your message.', 'nvhc-core' );
	} elseif ( mb_strlen( $v['message'] ) > NVHC_CONTACT_MAX ) {
		/* translators: %d maximum characters */
		$e['message'] = sprintf( __( 'Message must be %d characters or fewer.', 'nvhc-core' ), NVHC_CONTACT_MAX );
	} else {
		$reason = nvhc_core_contact_phi_reason( $v['message'] . ' ' . $v['name'] );
		if ( $reason ) {
			/* translators: %s kind of detail found, e.g. "health information" */
			$e['message'] = sprintf( __( 'Your message seems to include %s. For your privacy, please remove it. For medical questions, call your health center.', 'nvhc-core' ), $reason );
		}
	}
	if ( ! $v['ack'] ) {
		$e['ack'] = __( 'Confirm that your message does not include medical information.', 'nvhc-core' );
	}
	return array( 'values' => $v, 'errors' => $e );
}

/** Render one labelled field's error and describedby ids. */
function nvhc_core_contact_describedby( $field, array $errors, $hint = false ) {
	$ids = array();
	if ( $hint ) {
		$ids[] = 'nvhc-cf-' . $field . '-hint';
	}
	if ( isset( $errors[ $field ] ) ) {
		$ids[] = 'nvhc-cf-' . $field . '-error';
	}
	$out = $ids ? ' aria-describedby="' . esc_attr( implode( ' ', $ids ) ) . '"' : '';
	return $out . ( isset( $errors[ $field ] ) ? ' aria-invalid="true"' : '' );
}

function nvhc_core_contact_error( $field, array $errors ) {
	return isset( $errors[ $field ] ) ? '<p class="nvhc-field__error" id="nvhc-cf-' . esc_attr( $field ) . '-error"><span class="screen-reader-text">' . esc_html__( 'Error:', 'nvhc-core' ) . ' </span>' . esc_html( $errors[ $field ] ) . '</p>' : '';
}

add_shortcode(
	'nvhc_contact_form',
	function () {
		$values = array( 'name' => '', 'email' => '', 'topic' => '', 'message' => '', 'ack' => false );
		$errors = array();

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['nvhc_contact'] ) ) {
			if ( ! wp_verify_nonce( sanitize_key( $_POST['_nvhc_contact_nonce'] ?? '' ), 'nvhc_contact' ) ) {
				$errors['form'] = __( 'Your session expired. Please submit the form again.', 'nvhc-core' );
			} elseif ( ! empty( $_POST['nvhc_website'] ) ) {
				// Honeypot filled: treat as spam, show the same confirmation, do nothing.
				$errors = array();
				$done   = true;
			} else {
				$result = nvhc_core_contact_validate( $_POST );
				$values = $result['values'];
				$errors = $result['errors'];
				$done   = ! $errors;
			}
			if ( ! empty( $done ) ) {
				// DEMO: nothing is sent, stored or logged.
				return '<div class="nvhc-form-confirm" role="status" tabindex="-1" id="nvhc-contact-confirm">'
					. '<h2>' . esc_html__( 'Thank you for contacting us', 'nvhc-core' ) . '</h2>'
					. '<p>' . esc_html__( 'On the live site, the NVHC team would receive your message and reply by email.', 'nvhc-core' ) . '</p>'
					. '<p class="nvhc-demo-label">' . esc_html__( 'Demonstration: this message was not sent, stored or logged.', 'nvhc-core' ) . '</p>'
					. '<p><a href="' . esc_url( get_permalink() ) . '">' . esc_html__( 'Send another message', 'nvhc-core' ) . '</a></p></div>';
			}
		}

		$topics = nvhc_core_contact_topics();
		ob_start();
		if ( $errors ) :
			?>
			<div class="nvhc-error-summary" role="alert" tabindex="-1" id="nvhc-contact-errors">
				<h2><?php esc_html_e( 'Please fix the following', 'nvhc-core' ); ?></h2>
				<ul>
					<?php foreach ( $errors as $field => $msg ) : ?>
						<li><?php if ( 'form' === $field ) : echo esc_html( $msg ); else : ?><a href="#nvhc-cf-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $msg ); ?></a><?php endif; ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<form class="nvhc-contact-form" method="post" action="<?php echo esc_url( get_permalink() ); ?>" id="nvhc-contact" novalidate>
			<?php wp_nonce_field( 'nvhc_contact', '_nvhc_contact_nonce', false ); ?>
			<input type="hidden" name="nvhc_contact" value="1">
			<p class="nvhc-help"><?php esc_html_e( 'All fields are required.', 'nvhc-core' ); ?></p>
			<div class="nvhc-field">
				<label for="nvhc-cf-name"><?php esc_html_e( 'Your name', 'nvhc-core' ); ?></label>
				<?php echo nvhc_core_contact_error( 'name', $errors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<input class="nvhc-input" id="nvhc-cf-name" name="nvhc_name" type="text" maxlength="80" autocomplete="name" required value="<?php echo esc_attr( $values['name'] ); ?>"<?php echo nvhc_core_contact_describedby( 'name', $errors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			</div>
			<div class="nvhc-field">
				<label for="nvhc-cf-email"><?php esc_html_e( 'Email address', 'nvhc-core' ); ?></label>
				<p class="nvhc-help" id="nvhc-cf-email-hint"><?php esc_html_e( 'We will only use this to reply to you.', 'nvhc-core' ); ?></p>
				<?php echo nvhc_core_contact_error( 'email', $errors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<input class="nvhc-input" id="nvhc-cf-email" name="nvhc_email" type="email" maxlength="120" autocomplete="email" spellcheck="false" required value="<?php echo esc_attr( $values['email'] ); ?>"<?php echo nvhc_core_contact_describedby( 'email', $errors, true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			</div>
			<div class="nvhc-field">
				<label for="nvhc-cf-topic"><?php esc_html_e( 'Topic', 'nvhc-core' ); ?></label>
				<?php echo nvhc_core_contact_error( 'topic', $errors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<select class="nvhc-select" id="nvhc-cf-topic" name="nvhc_topic" required<?php echo nvhc_core_contact_describedby( 'topic', $errors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<option value=""><?php esc_html_e( 'Choose a topic', 'nvhc-core' ); ?></option>
					<?php foreach ( $topics as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $values['topic'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="nvhc-field">
				<label for="nvhc-cf-message"><?php esc_html_e( 'Message', 'nvhc-core' ); ?></label>
				<p class="nvhc-help" id="nvhc-cf-message-hint"><?php echo esc_html( sprintf( /* translators: %d max characters */ __( 'Do not include medical details, dates of birth or ID numbers. Up to %d characters.', 'nvhc-core' ), NVHC_CONTACT_MAX ) ); ?></p>
				<?php echo nvhc_core_contact_error( 'message', $errors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<textarea class="nvhc-input nvhc-textarea" id="nvhc-cf-message" name="nvhc_message" rows="6" maxlength="<?php echo (int) NVHC_CONTACT_MAX; ?>" required<?php echo nvhc_core_contact_describedby( 'message', $errors, true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_textarea( $values['message'] ); ?></textarea>
			</div>
			<div class="nvhc-field nvhc-field--hp" aria-hidden="true">
				<label for="nvhc-cf-website"><?php esc_html_e( 'Leave this field empty', 'nvhc-core' ); ?></label>
				<input id="nvhc-cf-website" name="nvhc_website" type="text" tabindex="-1" autocomplete="off">
			</div>
			<div class="nvhc-field">
				<?php echo nvhc_core_contact_error( 'ack', $errors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<label class="nvhc-check" for="nvhc-cf-ack"><input id="nvhc-cf-ack" name="nvhc_ack" type="checkbox" value="1" required<?php checked( $values['ack'] ); ?><?php echo nvhc_core_contact_describedby( 'ack', $errors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>> <?php esc_html_e( 'My message does not include medical information. I understand this form is not for medical questions or emergencies.', 'nvhc-core' ); ?></label>
			</div>
			<button class="nvhc-btn nvhc-btn--primary" type="submit"><?php esc_html_e( 'Send message', 'nvhc-core' ); ?></button>
		</form>
		<?php
		return ob_get_clean();
	}
);

/** Move focus to the error summary or confirmation after a POST (progressive enhancement). */
add_action(
	'wp_footer',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['nvhc_contact'] ) ) {
			return;
		}
		echo "<script>(function(){var el=document.getElementById('nvhc-contact-errors')||document.getElementById('nvhc-contact-confirm');if(el){el.focus();el.scrollIntoView({block:'start'});}})();</script>\n";
	}
);
