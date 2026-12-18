<?php
/**
 * Demo content importer: `wp eo seed` (also run by the Playground blueprints).
 * Idempotent: running it twice updates rather than duplicates.
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages the demo needs: slug => [title, excerpt (meta description), content].
 *
 * @return array<string, array{0:string,1:string,2:string}>
 */
function eo_demo_pages() {
	return array(
		'home'               => array( 'Home', 'Ember & Oak is a demo wood-fired restaurant: see the menu, book a table or order pickup in under a minute.', '' ),
		'menu'               => array( 'Menu', 'The Ember & Oak menu: starters, mains, sides, desserts and drinks cooked over oak, with vegetarian, vegan, gluten-free and spicy filters.', '' ),
		'order'              => array( 'Order pickup', 'Order Ember & Oak for pickup: choose dishes, spice level and add-ons, pick a 15-minute slot and pay at pickup (demo only).', '' ),
		'reservations'       => array( 'Reservations', 'Book a table at Ember & Oak: pick a date and party size and choose from live availability. Demo only, no real bookings.', '[eo_reservation_form]' ),
		'manage-reservation' => array( 'Your reservation', 'View or cancel an Ember & Oak reservation with your private link.', '[eo_manage_reservation]' ),
		'gift-cards'         => array( 'Gift cards', 'Ember & Oak gift cards with a personal message. Demo only: codes are generated for show and have no value.', '' ),
		'gift-card-print'    => array( 'Your gift card', 'Printable Ember & Oak demo gift card.', '' ),
		'events'             => array( 'Events & private dining', 'Private dining and events at Ember & Oak: an 18-seat private room, sample packages and an enquiry form.', '' ),
		'about'              => array( 'About', 'The story of Ember & Oak, a fictional wood-fired restaurant built around one oak-burning oven and a long grill.', "Ember & Oak began, in this story, with a secondhand oven and a stack of split oak behind a closed-down workshop on Cinder Row. The idea was simple: cook everything over fire, keep the room dark and warm, and make it easy to come back.\n\nToday the kitchen runs on one wood-fired oven and a long open grill. The fire is lit at noon and fed oak all evening. Bread is baked as the oven cools, vegetables are roasted straight in the coals, and the menu changes when the produce does.\n\nThe team is small and fictional, the oak is imaginary, and the welcome is meant to feel real." ),
		'contact'            => array( 'Contact', 'Contact Ember & Oak: hours, address, map link, parking and accessibility notes for this demo restaurant.', '' ),
		'pattern-library'    => array( 'Pattern library', 'Visual QA page for the Ember & Oak theme.', '' ),
		'order-status'       => array( 'Order status', 'Check the status of an Ember & Oak pickup order.', '' ),
	);
}

/**
 * Seed everything. Returns log lines.
 *
 * @return string[]
 */
function eo_seed() {
	$log  = array();
	$data = json_decode( (string) file_get_contents( EO_CORE_DIR . '/data/dishes.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

	// Site settings.
	update_option( 'blogname', 'Ember & Oak' );
	update_option( 'blogdescription', 'Wood-fired kitchen and bar (demo restaurant, fictional brand)' );
	update_option( 'timezone_string', 'America/New_York' );
	update_option( 'date_format', 'F j, Y' );
	update_option( 'time_format', 'g:i a' );
	update_option( 'blog_public', '1' );
	update_option( 'permalink_structure', '/%postname%/' );

	eo_register_content_types();

	// Terms.
	foreach ( $data['courses'] as $c ) {
		$term = term_exists( $c['slug'], 'eo_course' );
		if ( ! $term ) {
			$term = wp_insert_term( $c['name'], 'eo_course', array( 'slug' => $c['slug'] ) );
		}
		update_term_meta( (int) $term['term_id'], 'eo_order', $c['order'] );
	}
	foreach ( $data['dietary'] as $d ) {
		if ( ! term_exists( $d['slug'], 'eo_dietary' ) ) {
			wp_insert_term( $d['name'], 'eo_dietary', array( 'slug' => $d['slug'] ) );
		}
	}

	// Dishes (+ mirrored products through save_post).
	$course_order = array_column( $data['courses'], 'order', 'slug' );
	foreach ( $data['dishes'] as $i => $dish ) {
		$existing = get_page_by_path( $dish['slug'], OBJECT, 'eo_dish' );
		$post_id  = wp_insert_post(
			array(
				'ID'           => $existing ? $existing->ID : 0,
				'post_type'    => 'eo_dish',
				'post_status'  => 'publish',
				'post_title'   => $dish['name'],
				'post_name'    => $dish['slug'],
				'post_excerpt' => $dish['story'],
				'post_content' => '',
				'menu_order'   => $course_order[ $dish['course'] ] * 100 + $i,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			$log[] = 'dish failed: ' . $dish['slug'];
			continue;
		}
		update_post_meta( $post_id, '_eo_price', (float) $dish['price'] );
		update_post_meta( $post_id, '_eo_spice', (int) $dish['spice'] );
		update_post_meta( $post_id, '_eo_spice_adjustable', ! empty( $dish['spice_adjustable'] ) );
		update_post_meta( $post_id, '_eo_story', $dish['story'] );
		update_post_meta( $post_id, '_eo_ingredients', implode( ', ', $dish['ingredients'] ) );
		update_post_meta( $post_id, '_eo_image', $dish['image'] );
		update_post_meta( $post_id, '_eo_featured', ! empty( $dish['featured'] ) );
		update_post_meta( $post_id, '_eo_addons', wp_json_encode( isset( $dish['addons'] ) ? $data['addon_sets'][ $dish['addons'] ] : array() ) );
		wp_set_object_terms( $post_id, array( $dish['course'] ), 'eo_course' );
		wp_set_object_terms( $post_id, $dish['dietary'], 'eo_dietary' );
		eo_sync_dish_product( $post_id ); // Meta is set after insert, so sync again.
	}
	$log[] = count( $data['dishes'] ) . ' dishes seeded';

	// Pages.
	$ids = array();
	foreach ( eo_demo_pages() as $slug => $page ) {
		$existing     = get_page_by_path( $slug );
		$ids[ $slug ] = wp_insert_post(
			array(
				'ID'           => $existing ? $existing->ID : 0,
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page[0],
				'post_name'    => $slug,
				'post_excerpt' => $page[1],
				'post_content' => $page[2],
			)
		);
	}
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['home'] );
	$log[] = count( $ids ) . ' pages seeded';

	// Remove the default sample content.
	foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
		$p = get_page_by_path( $slug, OBJECT, $type );
		if ( $p ) {
			wp_delete_post( $p->ID, true );
		}
	}

	if ( class_exists( 'WooCommerce' ) ) {
		$log = array_merge( $log, eo_seed_woocommerce() );
	}

	do_action( 'eo_seed_after' );
	flush_rewrite_rules();
	$log[] = 'done';
	return $log;
}

/**
 * WooCommerce settings for a pickup-only demo store.
 *
 * @return string[]
 */
function eo_seed_woocommerce() {
	$opts = array(
		'woocommerce_store_address'                    => '14 Cinder Row',
		'woocommerce_store_city'                       => 'Harrow Bay',
		'woocommerce_store_postcode'                   => '00000',
		'woocommerce_default_country'                  => 'US:NY',
		'woocommerce_currency'                         => 'USD',
		'woocommerce_price_num_decimals'               => '2',
		'woocommerce_calc_taxes'                       => 'no',
		'woocommerce_enable_coupons'                   => 'no',
		'woocommerce_ship_to_countries'                => 'disabled',
		'woocommerce_calc_shipping'                    => 'no',
		'woocommerce_enable_guest_checkout'            => 'yes',
		'woocommerce_enable_checkout_login_reminder'   => 'no',
		'woocommerce_enable_signup_and_login_from_checkout' => 'no',
		'woocommerce_enable_myaccount_registration'    => 'no',
		'woocommerce_manage_stock'                     => 'no',
		'woocommerce_coming_soon'                      => 'no',
		'woocommerce_store_pages_only'                 => 'no',
		'woocommerce_task_list_hidden'                 => 'yes',
		'woocommerce_task_list_complete'               => 'yes',
		'woocommerce_show_marketplace_suggestions'     => 'no',
		'woocommerce_allow_tracking'                   => 'no',
		'woocommerce_analytics_enabled'                => 'no',
		'woocommerce_feature_order_attribution_enabled' => 'no',
		'woocommerce_checkout_phone_field'             => 'required',
		'woocommerce_checkout_company_field'           => 'hidden',
		'woocommerce_checkout_address_2_field'         => 'hidden',
		'woocommerce_cart_redirect_after_add'          => 'no',
		'woocommerce_enable_ajax_add_to_cart'          => 'yes',
	);
	foreach ( $opts as $k => $v ) {
		update_option( $k, $v );
	}
	update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );

	// Classic shortcode cart and checkout so the theme templates and hooks apply.
	foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $page => $shortcode ) {
		$id = wc_get_page_id( $page );
		if ( $id > 0 ) {
			wp_update_post(
				array(
					'ID'           => $id,
					'post_content' => $shortcode,
					'post_excerpt' => 'cart' === $page ? 'Your Ember & Oak pickup order.' : 'Choose a pickup time and place your Ember & Oak order. Pay at pickup, demo only.',
				)
			);
		}
	}
	$checkout = wc_get_page_id( 'checkout' );
	if ( $checkout > 0 ) {
		wp_update_post( array( 'ID' => $checkout, 'post_title' => 'Checkout' ) );
	}

	// Gateways: only Pay at pickup.
	update_option(
		'woocommerce_eo_pay_at_pickup_settings',
		array(
			'enabled'     => 'yes',
			'title'       => 'Pay at pickup',
			'description' => 'Demo only, no payment taken.',
		)
	);
	foreach ( array( 'bacs', 'cheque', 'cod', 'paypal' ) as $gw ) {
		$s            = (array) get_option( "woocommerce_{$gw}_settings", array() );
		$s['enabled'] = 'no';
		update_option( "woocommerce_{$gw}_settings", $s );
	}

	// Gift card product.
	$log = array();
	if ( function_exists( 'eo_ensure_gift_card_product' ) ) {
		$log[] = 'gift card product #' . eo_ensure_gift_card_product();
	}
	return $log;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Ember & Oak demo commands.
	 */
	class EO_CLI_Command {
		/**
		 * Seed dishes, products, pages and settings.
		 *
		 * ## EXAMPLES
		 *     wp eo seed
		 */
		public function seed() {
			foreach ( eo_seed() as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( 'Ember & Oak demo content ready.' );
		}
	}
}
