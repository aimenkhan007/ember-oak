<?php
/**
 * JSON-LD: Restaurant (marked as a demo, no ratings), Menu/MenuItem, BreadcrumbList, FAQPage.
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Breadcrumb trail for the current request.
 *
 * @return array<int, array{name:string,url:string}>
 */
function eo_breadcrumb_trail() {
	$trail = array(
		array(
			'name' => 'Home',
			'url'  => home_url( '/' ),
		),
	);
	if ( is_singular( 'eo_dish' ) ) {
		$dish    = eo_get_dish( get_queried_object_id() );
		$trail[] = array(
			'name' => 'Menu',
			'url'  => home_url( '/menu/' ),
		);
		if ( $dish['course'] ) {
			$trail[] = array(
				'name' => $dish['course_name'],
				'url'  => home_url( '/menu/#' . $dish['course'] ),
			);
		}
		$trail[] = array(
			'name' => $dish['name'],
			'url'  => $dish['url'],
		);
	} elseif ( is_page() && ! is_front_page() ) {
		$trail[] = array(
			'name' => get_the_title( get_queried_object_id() ),
			'url'  => get_permalink( get_queried_object_id() ),
		);
	} elseif ( is_search() ) {
		$trail[] = array(
			'name' => 'Search',
			'url'  => get_search_link(),
		);
	}
	return $trail;
}

/**
 * Schema.org diet for a dietary tag.
 *
 * @param string $slug Tag slug.
 */
function eo_schema_diet( $slug ) {
	return array(
		'vegetarian'  => 'https://schema.org/VegetarianDiet',
		'vegan'       => 'https://schema.org/VeganDiet',
		'gluten-free' => 'https://schema.org/GlutenFreeDiet',
	)[ $slug ] ?? null;
}

/**
 * MenuItem node.
 *
 * @param array<string,mixed> $dish Dish.
 */
function eo_schema_menu_item( $dish ) {
	$node = array(
		'@type'       => 'MenuItem',
		'@id'         => $dish['url'] . '#menuitem',
		'name'        => $dish['name'],
		'description' => $dish['story'],
		'url'         => $dish['url'],
		'offers'      => array(
			'@type'         => 'Offer',
			'price'         => number_format( (float) $dish['price'], 2, '.', '' ),
			'priceCurrency' => 'USD',
		),
	);
	if ( function_exists( 'eo_image_url' ) && $dish['image'] ) {
		$node['image'] = eo_image_url( $dish['image'], 800 );
	}
	$diets = array_values( array_filter( array_map( 'eo_schema_diet', array_keys( $dish['dietary'] ) ) ) );
	if ( $diets ) {
		$node['suitableForDiet'] = count( $diets ) === 1 ? $diets[0] : $diets;
	}
	return $node;
}

/**
 * Restaurant node.
 */
function eo_schema_restaurant() {
	$info  = eo_info();
	$days  = array( 'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday' );
	$hours = array();
	foreach ( $info['hours'] as $day => $range ) {
		if ( $range ) {
			$hours[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => 'https://schema.org/' . $days[ $day ],
				'opens'     => $range[0],
				'closes'    => $range[1],
			);
		}
	}
	return array(
		'@type'                     => 'Restaurant',
		'@id'                       => home_url( '/#restaurant' ),
		'name'                      => $info['name'],
		'description'               => $info['description'],
		'disambiguatingDescription' => 'Demo restaurant, fictional brand. Not a real business: no bookings, orders or payments are real.',
		'url'                       => home_url( '/' ),
		'image'                     => get_template_directory_uri() . '/assets/img/og-default.jpg',
		'telephone'                 => $info['phone'],
		'email'                     => $info['email'],
		'servesCuisine'             => $info['cuisine'],
		'priceRange'                => $info['price_range'],
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $info['street'],
			'addressLocality' => $info['city'],
			'postalCode'      => $info['postcode'],
			'addressCountry'  => $info['country'],
		),
		'openingHoursSpecification' => $hours,
		'hasMenu'                   => home_url( '/menu/' ),
		'acceptsReservations'       => home_url( '/reservations/' ),
		'potentialAction'           => array(
			array(
				'@type'  => 'ReserveAction',
				'target' => home_url( '/reservations/' ),
				'result' => array(
					'@type' => 'FoodEstablishmentReservation',
					'name'  => 'Table reservation (demo)',
				),
			),
			array(
				'@type'  => 'OrderAction',
				'target' => home_url( '/order/' ),
			),
		),
	);
}

add_action(
	'wp_head',
	function () {
		$graph = array();
		if ( is_front_page() || is_page( array( 'contact', 'about', 'reservations' ) ) ) {
			$graph[] = eo_schema_restaurant();
		}
		if ( is_page( 'menu' ) ) {
			$sections = array();
			foreach ( eo_get_courses() as $course ) {
				$sections[] = array(
					'@type'       => 'MenuSection',
					'name'        => $course->name,
					'hasMenuItem' => array_map( 'eo_schema_menu_item', eo_get_dishes( array( 'course' => $course->slug ) ) ),
				);
			}
			$graph[] = array(
				'@type'          => 'Menu',
				'@id'            => home_url( '/menu/#menu' ),
				'name'           => 'Ember & Oak menu (demo)',
				'url'            => home_url( '/menu/' ),
				'inLanguage'     => 'en',
				'hasMenuSection' => $sections,
			);
		}
		if ( is_singular( 'eo_dish' ) ) {
			$graph[] = eo_schema_menu_item( eo_get_dish( get_queried_object_id() ) );
		}
		if ( is_page( 'contact' ) ) {
			$graph[] = array(
				'@type'      => 'FAQPage',
				'mainEntity' => array_map(
					fn( $f ) => array(
						'@type'          => 'Question',
						'name'           => $f['q'],
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $f['a'],
						),
					),
					eo_faqs()
				),
			);
		}
		$trail = eo_breadcrumb_trail();
		if ( count( $trail ) > 1 ) {
			$items = array();
			foreach ( $trail as $i => $crumb ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => $crumb['name'],
					'item'     => $crumb['url'],
				);
			}
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $items,
			);
		}
		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $graph,
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			) . "</script>\n";
		}
	},
	5
);
