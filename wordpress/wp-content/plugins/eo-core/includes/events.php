<?php
/**
 * Events and private dining: sample packages and the enquiry form endpoint.
 *
 * The form posts straight to Web3Forms (free tier) when an access key is configured through the
 * EO_WEB3FORMS_KEY environment variable (or constant). Without a key it posts to a local demo
 * endpoint that validates, checks the honeypot and logs the enquiry to the Email log: nothing is sent.
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sample packages (fictional).
 *
 * @return array<int, array{name:string,guests:string,price:string,items:string[]}>
 */
function eo_event_packages() {
	return array(
		array(
			'name'   => 'The Hearth Table',
			'guests' => '8 to 12 guests',
			'price'  => '$65 per guest (sample)',
			'items'  => array( 'Four sharing starters from the fire', 'Choice of ribeye, sea bream or coal-roasted aubergine', 'Two sides and dessert' ),
		),
		array(
			'name'   => 'Private Room Supper',
			'guests' => '12 to 18 guests',
			'price'  => '$85 per guest (sample)',
			'items'  => array( 'Welcome spritz or alcohol-free spritz', 'Five courses cooked over oak', 'Printed menu with your names' ),
		),
		array(
			'name'   => 'Whole Restaurant',
			'guests' => 'Up to 40 seated, 60 standing',
			'price'  => 'From $3,200 (sample)',
			'items'  => array( 'Exclusive use for the evening', 'Live-fire chef station', 'Your own playlist and lighting' ),
		),
	);
}

/**
 * Enquiry form configuration.
 *
 * @return array{mode:string,action:string,access_key:string}
 */
function eo_enquiry_config() {
	$key = getenv( 'EO_WEB3FORMS_KEY' );
	if ( ! $key && defined( 'EO_WEB3FORMS_KEY' ) ) {
		$key = EO_WEB3FORMS_KEY;
	}
	if ( $key ) {
		return array(
			'mode'       => 'web3forms',
			'action'     => 'https://api.web3forms.com/submit',
			'access_key' => (string) $key,
		);
	}
	return array(
		'mode'       => 'demo',
		'action'     => rest_url( 'eo/v1/enquiry' ),
		'access_key' => '',
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'eo/v1',
			'/enquiry',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'eo_rest_enquiry',
			)
		);
	}
);

/**
 * Demo enquiry endpoint.
 *
 * @param WP_REST_Request $request Request.
 */
function eo_rest_enquiry( WP_REST_Request $request ) {
	if ( '' !== (string) $request->get_param( 'botcheck' ) ) {
		// Honeypot filled: pretend success, do nothing.
		return rest_ensure_response( array( 'success' => true, 'message' => 'Thanks.' ) );
	}
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	$rate = 'eo_enq_' . md5( $ip );
	$hits = (int) get_transient( $rate );
	if ( $hits >= 5 ) {
		return new WP_Error( 'eo_rate', __( 'Too many enquiries, please try again later.', 'eo-core' ), array( 'status' => 429 ) );
	}
	set_transient( $rate, $hits + 1, 10 * MINUTE_IN_SECONDS );

	$name    = sanitize_text_field( (string) $request->get_param( 'name' ) );
	$email   = sanitize_email( (string) $request->get_param( 'email' ) );
	$guests  = absint( $request->get_param( 'guests' ) );
	$date    = sanitize_text_field( (string) $request->get_param( 'date' ) );
	$package = sanitize_text_field( (string) $request->get_param( 'package' ) );
	$message = sanitize_textarea_field( (string) $request->get_param( 'message' ) );
	$errors  = array();
	if ( '' === $name ) {
		$errors['name'] = __( 'Please enter your name.', 'eo-core' );
	}
	if ( ! is_email( $email ) ) {
		$errors['email'] = __( 'Please enter a valid email address.', 'eo-core' );
	}
	if ( $guests < 2 || $guests > 60 ) {
		$errors['guests'] = __( 'Group size must be between 2 and 60.', 'eo-core' );
	}
	if ( $errors ) {
		return new WP_Error( 'eo_invalid', __( 'Please check the form.', 'eo-core' ), array( 'status' => 422, 'fields' => $errors ) );
	}
	wp_mail(
		'events@ember-oak.example',
		'Event enquiry (demo): ' . $name,
		"Name: {$name}\nEmail: {$email}\nGuests: {$guests}\nDate: {$date}\nPackage: {$package}\n\n{$message}"
	);
	return rest_ensure_response(
		array(
			'success' => true,
			'message' => __( 'Thank you. This is a demo, so nothing was sent: the enquiry was written to the Email log.', 'eo-core' ),
		)
	);
}
