<?php
/**
 * Restaurant details: the single source for hours, address and contact (all fictional).
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Restaurant information.
 *
 * @return array<string, mixed>
 */
function eo_info() {
	return apply_filters(
		'eo_info',
		array(
			'name'          => 'Ember & Oak',
			'tagline'       => 'Wood-fired kitchen and bar',
			'description'   => 'Ember & Oak is a demo restaurant and fictional brand: a warm, dark dining room where everything is cooked over oak.',
			'street'        => '14 Cinder Row',
			'city'          => 'Harrow Bay',
			'region'        => '',
			'postcode'      => '00000',
			'country'       => 'US',
			'phone'         => '+1-555-014-2380',
			'phone_display' => '(555) 014-2380',
			'email'         => 'hello@ember-oak.example',
			'map_url'       => 'https://www.openstreetmap.org/search?query=14%20Cinder%20Row%2C%20Harrow%20Bay',
			'cuisine'       => array( 'Wood-fired', 'Grill', 'Modern European' ),
			'price_range'   => '$$',
			'capacity'      => 40,
			'private_room'  => 18,
			'hours'         => array(
				'mon' => null,
				'tue' => array( '17:00', '22:00' ),
				'wed' => array( '17:00', '22:00' ),
				'thu' => array( '17:00', '22:00' ),
				'fri' => array( '17:00', '23:00' ),
				'sat' => array( '12:00', '23:00' ),
				'sun' => array( '12:00', '21:00' ),
			),
		)
	);
}

/**
 * Frequently asked questions (rendered on Contact and printed as FAQPage schema).
 *
 * @return array<int, array{q:string,a:string}>
 */
function eo_faqs() {
	return array(
		array(
			'q' => 'Is Ember & Oak a real restaurant?',
			'a' => 'No. Ember & Oak is a demo restaurant and fictional brand built to show a restaurant website. Bookings, orders and gift cards are not real and no payment is taken.',
		),
		array(
			'q' => 'Where can I park?',
			'a' => 'The fictional Cinder Row car park is two minutes away and free after 6 pm. There are two accessible bays outside the front door.',
		),
		array(
			'q' => 'Is the restaurant step-free?',
			'a' => 'Yes. The entrance, the main dining room and the accessible restroom are step-free, and the bar has a lowered section.',
		),
		array(
			'q' => 'Can you cater for allergies and dietary needs?',
			'a' => 'Every dish is tagged vegetarian, vegan, gluten-free or spicy where it applies. Tell us about allergies in the special requests box when you book.',
		),
		array(
			'q' => 'How does pickup work?',
			'a' => 'Choose a 15-minute pickup slot at checkout and pay at pickup. Each slot takes a limited number of orders so food leaves the fire on time.',
		),
		array(
			'q' => 'How large a group can book online?',
			'a' => 'Up to 8 guests online. For larger groups see Events and private dining.',
		),
	);
}

/**
 * Hours keyed by ISO weekday number (1 = Monday) for the slot calculators.
 *
 * @return array<int, array{0:string,1:string}|null>
 */
function eo_hours_by_weekday() {
	$map = array( 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7 );
	$out = array();
	foreach ( eo_info()['hours'] as $day => $range ) {
		$out[ $map[ $day ] ] = $range;
	}
	return $out;
}
