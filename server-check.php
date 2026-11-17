<?php
/**
 * Server-side check (since 1.0.3).
 *
 * Most spam bots never run JavaScript: they post straight to the form's own
 * address, so the browser check never sees them. This checks every submission to
 * the supported form plugins on the server as well:
 *
 * - A submission the browser check already passed carries a signed pass from
 *   LeadShield (the hidden ls_pass field). The pass is verified here, offline,
 *   with LeadShield's public key, and accepted once. Nothing is sent anywhere and
 *   nothing is counted twice.
 * - Anything else (a bot posting directly, or a visitor whose browser didn't run
 *   the script) is sent to LeadShield from this server for a verdict.
 *
 * Fail-open, like the browser check: if LeadShield is slow, unreachable or the
 * account is over its limit, the submission goes through.
 *
 * @package LeadShield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'LEADSHIELD_API_BASE' ) ) {
	define( 'LEADSHIELD_API_BASE', 'https://leadshield.ai' ); // Override in wp-config.php for testing only.
}
define( 'LEADSHIELD_OPTION_SERVER_CHECK', 'leadshield_server_check' );

/**
 * The message a blocked visitor sees: the same as the browser check's.
 *
 * @return string
 */
function leadshield_blocked_message() {
	return __( 'This submission could not be verified. Please check your details and try again.', 'leadshield' );
}

/**
 * Is the server-side check switched on and set up?
 *
 * @return bool
 */
function leadshield_server_check_on() {
	// Off while "Limit to specific forms" is set: the server can't tell a form the
	// owner chose to leave alone from one a bot posted to directly.
	return '' !== trim( (string) get_option( LEADSHIELD_OPTION_KEY, '' ) )
		&& (bool) get_option( LEADSHIELD_OPTION_SERVER_CHECK, '1' )
		&& '' === trim( (string) get_option( LEADSHIELD_OPTION_SELECTOR, '' ) );
}

/**
 * The lead fields in a submission, from a flat list of field values.
 *
 * Form plugins name fields however the site owner likes, so an email address is
 * found by its value, a phone number by its name or its digits, and a message as
 * the longest text.
 *
 * @param array $values Field name => value.
 * @param array $typed  Optional: known 'email', 'phone', 'message', 'name' values.
 * @return array
 */
function leadshield_lead_from( $values, $typed = array() ) {
	$lead = array_merge(
		array(
			'email'        => '',
			'phone'        => '',
			'message'      => '',
			'full_name'    => '',
			'company_name' => '',
		),
		array_filter( $typed )
	);
	foreach ( $values as $name => $value ) {
		if ( is_array( $value ) ) {
			$value = implode( ' ', array_filter( $value, 'is_scalar' ) );
		}
		$value = trim( wp_strip_all_tags( (string) $value ) );
		$name  = strtolower( (string) $name );
		if ( '' === $value || 0 === strpos( $name, '_' ) || 'ls_pass' === $name || 'ls_website_url' === $name ) {
			continue;
		}
		if ( '' === $lead['email'] && is_email( $value ) ) {
			$lead['email'] = $value;
		} elseif ( '' === $lead['phone'] && preg_match( '/phone|tel|mobile/', $name ) && preg_match_all( '/\d/', $value ) >= 7 ) {
			$lead['phone'] = $value;
		} elseif ( '' === $lead['company_name'] && preg_match( '/company|organi[sz]ation|business/', $name ) ) {
			$lead['company_name'] = $value;
		} elseif ( '' === $lead['full_name'] && preg_match( '/name/', $name ) && ! preg_match( '/company|user|file|domain|site/', $name ) ) {
			$lead['full_name'] = $value;
		} elseif ( strlen( $value ) > strlen( $lead['message'] ) && strlen( $value ) >= 20 && ! is_email( $value ) ) {
			$lead['message'] = $value;
		}
	}
	return $lead;
}

/**
 * LeadShield's public key for passes: cached for a day, fetched again at most
 * every 10 minutes when a pass fails to verify (the key changed).
 *
 * @param bool $refresh Fetch it again.
 * @return string Raw 32-byte key, or '' if unavailable.
 */
function leadshield_pass_key( $refresh = false ) {
	$key = get_transient( 'leadshield_pass_key' );
	if ( $key && ! $refresh ) {
		return base64_decode( $key ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	}
	if ( $refresh && get_transient( 'leadshield_pass_key_fetched' ) ) {
		return $key ? base64_decode( $key ) : ''; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	}
	set_transient( 'leadshield_pass_key_fetched', 1, 10 * MINUTE_IN_SECONDS );
	$response = wp_remote_get( LEADSHIELD_API_BASE . '/api/pass-key', array( 'timeout' => 4 ) );
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return $key ? base64_decode( $key ) : ''; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $body['key'] ) || 32 !== strlen( (string) base64_decode( $body['key'], true ) ) ) { // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		return '';
	}
	set_transient( 'leadshield_pass_key', $body['key'], DAY_IN_SECONDS );
	return base64_decode( $body['key'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
}

/**
 * Can this server check a pass's signature? PHP 7.2+ usually has sodium built in;
 * where a host has switched it off, WordPress ships a pure-PHP copy.
 *
 * @return bool
 */
function leadshield_can_verify() {
	if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) && file_exists( ABSPATH . WPINC . '/sodium_compat/autoload.php' ) ) {
		require_once ABSPATH . WPINC . '/sodium_compat/autoload.php';
	}
	return function_exists( 'sodium_crypto_sign_verify_detached' );
}

/**
 * URL-safe base64 without padding, as LeadShield writes passes.
 *
 * @param string $text Encoded text.
 * @return string|false
 */
function leadshield_unb64( $text ) {
	$text = strtr( $text, '-_', '+/' );
	return base64_decode( $text . str_repeat( '=', ( 4 - strlen( $text ) % 4 ) % 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
}

/**
 * The verdict a pass carries, or null if it isn't a genuine, unused, unexpired
 * pass for this site's account and this lead.
 *
 * @param string $token The ls_pass value.
 * @param array  $lead  The submission's lead fields.
 * @return array|null
 */
function leadshield_read_pass( $token, $lead ) {
	$parts = explode( '.', $token );
	if ( 2 !== count( $parts ) || ! leadshield_can_verify() ) {
		return null;
	}
	$signature = leadshield_unb64( $parts[1] );
	$payload   = json_decode( (string) leadshield_unb64( $parts[0] ), true );
	if ( ! $signature || 64 !== strlen( $signature ) || ! is_array( $payload ) ) {
		return null;
	}
	$valid = false;
	foreach ( array( false, true ) as $refresh ) {
		$key = leadshield_pass_key( $refresh );
		if ( 32 === strlen( $key ) ) {
			try {
				$valid = sodium_crypto_sign_verify_detached( $signature, $parts[0], $key );
			} catch ( Exception $e ) {
				$valid = false;
			}
		}
		if ( $valid ) {
			break;
		}
	}
	if ( ! $valid ) {
		return null;
	}
	$api_key = trim( (string) get_option( LEADSHIELD_OPTION_KEY, '' ) );
	if ( empty( $payload['k'] ) || substr( hash( 'sha256', $api_key ), 0, 16 ) !== $payload['k'] ) {
		return null; // Another account's pass.
	}
	if ( empty( $payload['x'] ) || (int) $payload['x'] < time() ) {
		return null; // Expired.
	}
	$basis = '' !== $lead['email'] ? strtolower( trim( $lead['email'] ) ) : preg_replace( '/\D/', '', $lead['phone'] );
	if ( '' !== $basis && ! empty( $payload['c'] ) && substr( hash( 'sha256', $basis ), 0, 24 ) !== $payload['c'] ) {
		return null; // A pass for a different lead.
	}
	$nonce = isset( $payload['n'] ) ? preg_replace( '/[^a-f0-9]/', '', (string) $payload['n'] ) : '';
	if ( '' === $nonce || get_transient( 'leadshield_used_' . $nonce ) ) {
		return null; // Each pass works once.
	}
	set_transient( 'leadshield_used_' . $nonce, 1, 20 * MINUTE_IN_SECONDS );
	return $payload;
}

/**
 * The visitor's IP address as this server saw the connection. A proxy in front of
 * the site (Cloudflare, a load balancer) can be trusted with the leadshield_visitor_ip filter.
 *
 * @return string
 */
function leadshield_visitor_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return (string) apply_filters( 'leadshield_visitor_ip', $ip );
}

/**
 * Decides one submission: true to let it through, false to stop it.
 *
 * @param array $lead         The submission's lead fields (leadshield_lead_from).
 * @param bool  $carries_pass Whether this form plugin sends the browser's hidden
 *                            pass field to the server. Ninja Forms builds its own
 *                            submission, so it may not: those are checked without
 *                            counting a missing pass against them.
 * @return bool
 */
function leadshield_allows( $lead, $carries_pass = true ) {
	if ( ! leadshield_server_check_on() ) {
		return true;
	}
	if ( '' === $lead['email'] && preg_match_all( '/\d/', $lead['phone'] ) < 7 ) {
		return true; // Nothing to check: the browser check lets these through too.
	}
	$block_suspicious = (bool) get_option( LEADSHIELD_OPTION_BLOCK_SUSPICIOUS, '1' );
	$token            = isset( $_POST['ls_pass'] ) ? sanitize_text_field( wp_unslash( $_POST['ls_pass'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only, verified by signature.

	$state = $carries_pass ? 'none' : 'unsupported';
	if ( 'timeout' === $token ) {
		$state = 'timeout'; // The browser tried; LeadShield didn't answer in time.
	} elseif ( '' !== $token && ! leadshield_can_verify() ) {
		$state = 'unsupported'; // A pass we can't check here is never held against the visitor.
	} elseif ( '' !== $token ) {
		$pass = leadshield_read_pass( $token, $lead );
		if ( null !== $pass ) {
			if ( ! empty( $pass['o'] ) ) {
				return true; // Observe mode: never blocks.
			}
			$verdict = isset( $pass['r'] ) ? (string) $pass['r'] : 'valid';
			return ! ( 'invalid' === $verdict || ( 'suspicious' === $verdict && $block_suspicious ) );
		}
		$state = 'invalid_pass';
	}

	$referer  = wp_get_raw_referer();
	$response = wp_remote_post(
		LEADSHIELD_API_BASE . '/api/validate',
		array(
			'timeout' => 4,
			'headers' => array(
				'Content-Type' => 'application/json',
				'X-API-Key'    => trim( (string) get_option( LEADSHIELD_OPTION_KEY, '' ) ),
			),
			'body'    => wp_json_encode(
				array(
					'email'         => $lead['email'],
					'phone'         => $lead['phone'],
					'full_name'     => $lead['full_name'],
					'company_name'  => $lead['company_name'],
					'message'       => $lead['message'],
					'ip'            => leadshield_visitor_ip(),
					'user_agent'    => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
					'form_url'      => $referer ? esc_url_raw( $referer ) : home_url( '/' ),
					'server_check'  => 'wordpress',
					'browser_state' => $state,
				)
			),
		)
	);
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return true; // Fail open: slow, unreachable, over the monthly limit or the plan has ended.
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) || ! empty( $body['observe'] ) ) {
		return true;
	}
	$verdict = isset( $body['result'] ) ? (string) $body['result'] : 'valid';
	return ! ( 'invalid' === $verdict || ( 'suspicious' === $verdict && $block_suspicious ) );
}

/*
 * The form plugins. Each hook runs before the plugin saves the entry or sends its
 * emails, and uses that plugin's own way of stopping a submission.
 */

/**
 * Contact Form 7: a stopped submission is marked as spam, so CF7 shows its spam message.
 *
 * @param bool   $spam       Already spam.
 * @param object $submission WPCF7_Submission.
 * @return bool
 */
function leadshield_cf7_spam( $spam, $submission = null ) {
	if ( $spam || ! is_object( $submission ) ) {
		return $spam;
	}
	$typed = array();
	$form  = $submission->get_contact_form();
	$data  = $submission->get_posted_data();
	if ( $form ) {
		foreach ( $form->scan_form_tags() as $tag ) {
			$value = isset( $data[ $tag->name ] ) ? $data[ $tag->name ] : '';
			if ( is_array( $value ) ) {
				$value = implode( ' ', $value );
			}
			if ( 'email' === $tag->basetype && empty( $typed['email'] ) ) {
				$typed['email'] = $value;
			} elseif ( 'tel' === $tag->basetype && empty( $typed['phone'] ) ) {
				$typed['phone'] = $value;
			} elseif ( 'textarea' === $tag->basetype && empty( $typed['message'] ) ) {
				$typed['message'] = $value;
			}
		}
	}
	return ! leadshield_allows( leadshield_lead_from( $data, $typed ) );
}
add_filter( 'wpcf7_spam', 'leadshield_cf7_spam', 20, 2 );

/**
 * WPForms: a form-level error stops the entry and the emails.
 *
 * @param array $fields    Processed fields.
 * @param array $entry     Raw entry.
 * @param array $form_data Form settings.
 */
function leadshield_wpforms( $fields, $entry, $form_data ) {
	$values = array();
	$typed  = array();
	foreach ( (array) $fields as $field ) {
		$value = isset( $field['value'] ) ? $field['value'] : '';
		$type  = isset( $field['type'] ) ? $field['type'] : '';
		$values[ ( isset( $field['name'] ) ? $field['name'] : $type ) . '_' . ( isset( $field['id'] ) ? $field['id'] : '' ) ] = $value;
		if ( 'email' === $type && empty( $typed['email'] ) ) {
			$typed['email'] = $value;
		} elseif ( 'phone' === $type && empty( $typed['phone'] ) ) {
			$typed['phone'] = $value;
		} elseif ( 'textarea' === $type && empty( $typed['message'] ) ) {
			$typed['message'] = $value;
		} elseif ( 'name' === $type && empty( $typed['full_name'] ) ) {
			$typed['full_name'] = $value;
		}
	}
	if ( ! leadshield_allows( leadshield_lead_from( $values, $typed ) ) && function_exists( 'wpforms' ) ) {
		$form_id = isset( $form_data['id'] ) ? $form_data['id'] : 0;
		wpforms()->process->errors[ $form_id ]['header'] = leadshield_blocked_message();
	}
}
add_action( 'wpforms_process', 'leadshield_wpforms', 10, 3 );

/**
 * Gravity Forms: a stopped entry is marked as spam, so it's kept in Spam and no
 * notifications go out.
 *
 * @param bool  $is_spam Already spam.
 * @param array $form    The form.
 * @param array $entry   The entry.
 * @return bool
 */
function leadshield_gravity_spam( $is_spam, $form, $entry ) {
	if ( $is_spam || empty( $form['fields'] ) ) {
		return $is_spam;
	}
	$values = array();
	$typed  = array();
	foreach ( $form['fields'] as $field ) {
		$id    = is_object( $field ) ? $field->id : ( isset( $field['id'] ) ? $field['id'] : '' );
		$type  = is_object( $field ) ? $field->type : ( isset( $field['type'] ) ? $field['type'] : '' );
		$value = '';
		foreach ( (array) $entry as $key => $entry_value ) {
			if ( (string) $key === (string) $id || 0 === strpos( (string) $key, $id . '.' ) ) {
				$value = trim( $value . ' ' . $entry_value );
			}
		}
		$values[ $type . '_' . $id ] = $value;
		if ( 'email' === $type && empty( $typed['email'] ) ) {
			$typed['email'] = $value;
		} elseif ( 'phone' === $type && empty( $typed['phone'] ) ) {
			$typed['phone'] = $value;
		} elseif ( 'textarea' === $type && empty( $typed['message'] ) ) {
			$typed['message'] = $value;
		} elseif ( 'name' === $type && empty( $typed['full_name'] ) ) {
			$typed['full_name'] = $value;
		}
	}
	return ! leadshield_allows( leadshield_lead_from( $values, $typed ) );
}
add_filter( 'gform_entry_is_spam', 'leadshield_gravity_spam', 10, 3 );

/**
 * Elementor Pro forms: an error on the first field stops the submission.
 *
 * @param object $record       The form record.
 * @param object $ajax_handler The response handler.
 */
function leadshield_elementor( $record, $ajax_handler ) {
	$fields = (array) $record->get( 'fields' );
	$values = array();
	$typed  = array();
	$first  = '';
	foreach ( $fields as $id => $field ) {
		$value = isset( $field['value'] ) ? $field['value'] : '';
		$type  = isset( $field['type'] ) ? $field['type'] : '';
		if ( '' === $first ) {
			$first = $id;
		}
		$values[ $id ] = $value;
		if ( 'email' === $type && empty( $typed['email'] ) ) {
			$typed['email'] = $value;
		} elseif ( 'tel' === $type && empty( $typed['phone'] ) ) {
			$typed['phone'] = $value;
		} elseif ( 'textarea' === $type && empty( $typed['message'] ) ) {
			$typed['message'] = $value;
		}
	}
	if ( '' !== $first && ! leadshield_allows( leadshield_lead_from( $values, $typed ) ) ) {
		$ajax_handler->add_error( $first, leadshield_blocked_message() );
	}
}
add_action( 'elementor_pro/forms/validation', 'leadshield_elementor', 10, 2 );

/**
 * Ninja Forms: a form-level error stops the submission.
 *
 * @param array $form_data The submission.
 * @return array
 */
function leadshield_ninja( $form_data ) {
	$values = array();
	foreach ( isset( $form_data['fields'] ) ? (array) $form_data['fields'] : array() as $id => $field ) {
		$key            = isset( $field['key'] ) ? $field['key'] : $id;
		$values[ $key ] = isset( $field['value'] ) ? $field['value'] : '';
	}
	if ( ! leadshield_allows( leadshield_lead_from( $values ), false ) ) {
		$form_data['errors']['form']['leadshield'] = leadshield_blocked_message();
	}
	return $form_data;
}
add_filter( 'ninja_forms_submit_data', 'leadshield_ninja' );

/**
 * Formidable Forms: an error stops the entry.
 *
 * @param array $errors Errors so far.
 * @param array $values The submission.
 * @return array
 */
function leadshield_formidable( $errors, $values ) {
	if ( ! empty( $errors ) || empty( $values['item_meta'] ) ) {
		return $errors;
	}
	$fields = array();
	foreach ( (array) $values['item_meta'] as $id => $value ) {
		if ( is_numeric( $id ) ) {
			$fields[ 'field_' . $id ] = $value;
		}
	}
	if ( ! leadshield_allows( leadshield_lead_from( $fields ) ) ) {
		$errors['leadshield'] = leadshield_blocked_message();
	}
	return $errors;
}
add_filter( 'frm_validate_entry', 'leadshield_formidable', 10, 2 );

/**
 * WooCommerce account registration.
 *
 * @param WP_Error $errors   Errors so far.
 * @param string   $username Username.
 * @param string   $password Password.
 * @param string   $email    Email address.
 * @return WP_Error
 */
function leadshield_woocommerce_registration( $errors, $username, $password, $email ) {
	if ( is_wp_error( $errors ) && $errors->has_errors() ) {
		return $errors;
	}
	$lead = leadshield_lead_from( array(), array( 'email' => $email, 'full_name' => $username ) );
	if ( ! leadshield_allows( $lead ) ) {
		$errors->add( 'leadshield', leadshield_blocked_message() );
	}
	return $errors;
}
add_filter( 'woocommerce_process_registration_errors', 'leadshield_woocommerce_registration', 10, 4 );
