<?php
/**
 * Every wp_mail() call is written to the Email log table and NOT sent (demo).
 *
 * @package EOReservations
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'pre_wp_mail',
	function ( $short_circuit, $atts ) {
		global $wpdb;
		if ( null !== $short_circuit ) {
			return $short_circuit;
		}
		$to      = is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : (string) $atts['to'];
		$headers = is_array( $atts['headers'] ) ? implode( "\n", $atts['headers'] ) : (string) $atts['headers'];
		$wpdb->insert( // phpcs:ignore WordPress.DB
			eo_res_tables()['mail'],
			array(
				'logged_at' => current_time( 'mysql' ),
				'to_addr'   => $to,
				'subject'   => (string) $atts['subject'],
				'body'      => wp_strip_all_tags( (string) $atts['message'] ),
				'headers'   => $headers,
			)
		);
		return true; // Reported as sent, but nothing left the server.
	},
	10,
	2
);
