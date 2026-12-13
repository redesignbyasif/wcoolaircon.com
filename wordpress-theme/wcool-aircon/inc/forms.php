<?php
/**
 * Lead generation forms — STRICT 4-field contract:
 * name, phone, service_type, description. No other fields, ever.
 *
 * Submissions hit a nonce-protected REST endpoint, are validated
 * server-side, stored as the "wcool_enquiry" post type and emailed to the
 * site administrator. No third-party services, no credentials in code.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Allowed service types (same list rendered in the form). */
function wcool_service_types() {
	return array(
		'General aircon servicing',
		'Maintenance plan / contract',
		'Chemical wash',
		'Chemical overhaul',
		'Aircon repair / fault fixing',
		'Troubleshooting / diagnosis',
		'Gas top-up or leak check',
		'Water leakage repair',
		'New installation',
		'Replacement / upgrade',
		'Piping works',
		'Parts replacement',
		'Condenser cleaning',
		'Commercial / office aircon',
		'Not sure — please advise',
	);
}

/** Enquiries post type (private admin record of each submission). */
function wcool_register_enquiry_cpt() {
	register_post_type( 'wcool_enquiry', array(
		'labels'        => array(
			'name'          => __( 'Enquiries', 'wcool-aircon' ),
			'singular_name' => __( 'Enquiry', 'wcool-aircon' ),
			'add_new_item'  => __( 'Add New Enquiry', 'wcool-aircon' ),
		),
		'public'        => false,
		'show_ui'       => true,
		'show_in_menu'  => true,
		'menu_icon'     => 'dashicons-email-alt',
		'supports'      => array( 'title', 'editor' ),
		'capability_type' => 'post',
		'map_meta_cap'  => true,
	) );
}
add_action( 'init', 'wcool_register_enquiry_cpt' );

/** Phone + service columns in the Enquiries list. */
function wcool_enquiry_columns( $columns ) {
	$columns['wcool_phone']   = __( 'Phone', 'wcool-aircon' );
	$columns['wcool_service'] = __( 'Service', 'wcool-aircon' );
	$columns['wcool_date']    = __( 'Received', 'wcool-aircon' );
	return $columns;
}
add_filter( 'manage_wcool_enquiry_posts_columns', 'wcool_enquiry_columns' );

function wcool_enquiry_column_values( $column, $post_id ) {
	if ( 'wcool_phone' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_wcool_phone', true ) );
	}
	if ( 'wcool_service' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_wcool_service', true ) );
	}
	if ( 'wcool_date' === $column ) {
		echo esc_html( get_the_date( 'Y-m-d H:i', $post_id ) );
	}
}
add_action( 'manage_wcool_enquiry_posts_custom_column', 'wcool_enquiry_column_values', 10, 2 );

/** REST route: POST /wp-json/wcool/v1/enquiry */
function wcool_register_rest_routes() {
	register_rest_route( 'wcool/v1', '/enquiry', array(
		'methods'             => 'POST',
		'callback'            => 'wcool_handle_enquiry',
		'permission_callback' => '__return_true', // nonce verified inside the callback
	) );
}
add_action( 'rest_api_init', 'wcool_register_rest_routes' );

/**
 * Validate + persist one enquiry.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function wcool_handle_enquiry( WP_REST_Request $request ) {
	// 1) Nonce (sent as X-WP-Nonce by main.js).
	$nonce = $request->get_header( 'X-WP-Nonce' );
	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error( 'wcool_forbidden', 'Invalid request token.', array( 'status' => 403 ) );
	}

	// 2) Light rate limit: 5 submissions per IP per 10 minutes.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$rkey  = 'wcool_rl_' . md5( $ip ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.md5_md5
	$count = (int) get_transient( $rkey );
	if ( $count >= 5 ) {
		return new WP_Error( 'wcool_rate', 'Too many enquiries — please WhatsApp +65 8627 8810 instead.', array( 'status' => 429 ) );
	}

	// 3) Sanitize + validate the four allowed fields.
	$name        = sanitize_text_field( (string) $request->get_param( 'name' ) );
	$phone       = sanitize_text_field( (string) $request->get_param( 'phone' ) );
	$service     = sanitize_text_field( (string) $request->get_param( 'service_type' ) );
	$description = sanitize_textarea_field( (string) $request->get_param( 'description' ) );
	$page        = sanitize_text_field( (string) $request->get_param( 'page' ) );

	$errors = array();
	if ( mb_strlen( $name ) < 2 ) {
		$errors['name'] = 'Please enter your name.';
	}
	if ( ! preg_match( '/^[+0-9][0-9\s\-()]{6,19}$/', $phone ) ) {
		$errors['phone'] = 'Please enter a valid phone number.';
	}
	if ( ! in_array( $service, wcool_service_types(), true ) ) {
		$errors['service_type'] = 'Please choose a service type.';
	}
	if ( mb_strlen( $description ) > 2000 ) {
		$errors['description'] = 'Description is too long (max 2000 characters).';
	}
	if ( $errors ) {
		return new WP_Error( 'wcool_invalid', 'Please correct the form.', array( 'status' => 400, 'fields' => $errors ) );
	}

	set_transient( $rkey, $count + 1, 10 * MINUTE_IN_SECONDS );

	// 4) Store as an Enquiry record.
	$post_id = wp_insert_post( array(
		'post_type'    => 'wcool_enquiry',
		'post_status'  => 'publish',
		'post_title'   => $name . ' — ' . $service,
		'post_content' => $description ? $description : '(no description provided)',
	) );
	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( (int) $post_id, '_wcool_phone', $phone );
		update_post_meta( (int) $post_id, '_wcool_service', $service );
		update_post_meta( (int) $post_id, '_wcool_page', $page );
	}

	// 5) Email notification (no credentials involved).
	$to = apply_filters( 'wcool_enquiry_recipient', get_option( 'admin_email' ) );
	$subject = sprintf( '[W COOL Website] New %s enquiry from %s', $service, $name );
	$body    = sprintf(
		"Name: %s\nPhone: %s\nService type: %s\nPage: %s\n\nDescription:\n%s\n",
		$name,
		$phone,
		$service,
		$page ? $page : '-',
		$description ? $description : '-'
	);
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	wp_mail( $to, $subject, $body, $headers ); // phpcs:ignore WordPress.VIP

	return new WP_REST_Response( array(
		'ok'      => true,
		'message' => 'Enquiry received — we reply within 1 hour.',
	), 200 );
}
