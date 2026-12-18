<?php
/**
 * No real email leaves this demo. eo-reservations logs mail to its Email log screen;
 * if that plugin is inactive, mail is still blocked here.
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'pre_wp_mail',
	function ( $short_circuit ) {
		return null === $short_circuit ? true : $short_circuit; // Pretend it was sent; nothing is.
	},
	99
);
