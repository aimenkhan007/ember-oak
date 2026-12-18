<?php
/**
 * WooCommerce for pickup only.
 *
 * - no shipping, no billing address, no card gateways
 * - a single "Pay at pickup" method (demo only, no payment taken)
 * - required pickup slot: 15 minutes, opening hours, prep buffer, 8 orders per slot enforced on the server
 * - customer emails disabled
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

use EO\Core\PickupSlots;

const EO_ACTIVE_ORDER_STATUSES = array( 'pending', 'processing', 'on-hold', 'completed' );

// ---------------------------------------------------------------------------
// Pay at pickup gateway.
// ---------------------------------------------------------------------------

/**
 * Pay at pickup: places the order, takes no payment, collects no card data.
 */
class EO_Gateway_Pay_At_Pickup extends WC_Payment_Gateway {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = 'eo_pay_at_pickup';
		$this->method_title       = __( 'Pay at pickup', 'eo-core' );
		$this->method_description = __( 'Demo only, no payment taken. The order is placed and paid in person at pickup.', 'eo-core' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );
		$this->init_form_fields();
		$this->init_settings();
		$this->title       = $this->get_option( 'title', __( 'Pay at pickup', 'eo-core' ) );
		$this->description = $this->get_option( 'description', __( 'Demo only, no payment taken.', 'eo-core' ) );
		$this->enabled     = $this->get_option( 'enabled', 'yes' );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Settings fields.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'Enable', 'eo-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable Pay at pickup', 'eo-core' ),
				'default' => 'yes',
			),
			'title'       => array(
				'title'   => __( 'Title', 'eo-core' ),
				'type'    => 'text',
				'default' => __( 'Pay at pickup', 'eo-core' ),
			),
			'description' => array(
				'title'   => __( 'Description', 'eo-core' ),
				'type'    => 'textarea',
				'default' => __( 'Demo only, no payment taken.', 'eo-core' ),
			),
		);
	}

	/**
	 * Place the order without taking payment.
	 *
	 * @param int $order_id Order ID.
	 * @return array{result:string,redirect:string}
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$order->update_status( 'processing', __( 'Pay at pickup (demo only, no payment taken).', 'eo-core' ) );
		WC()->cart->empty_cart();
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}
}

add_filter( 'woocommerce_payment_gateways', fn() => array( 'EO_Gateway_Pay_At_Pickup' ), 100 );
add_filter(
	'woocommerce_available_payment_gateways',
	fn( $gateways ) => array_intersect_key( $gateways, array( 'eo_pay_at_pickup' => true ) ),
	100
);

// ---------------------------------------------------------------------------
// No shipping, no address.
// ---------------------------------------------------------------------------

add_filter( 'woocommerce_cart_needs_shipping', '__return_false' );
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );
add_filter( 'woocommerce_ship_to_different_address_checked', '__return_false' );
add_filter( 'woocommerce_enable_order_notes_field', '__return_true' );
add_filter( 'woocommerce_order_button_text', fn() => __( 'Place pickup order', 'eo-core' ) );
add_filter( 'default_checkout_billing_country', fn() => 'US' );

add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		$keep = array( 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email' );
		foreach ( array_keys( $fields['billing'] ) as $key ) {
			if ( ! in_array( $key, $keep, true ) ) {
				unset( $fields['billing'][ $key ] );
			}
		}
		$fields['billing']['billing_first_name']['autocomplete'] = 'given-name';
		$fields['billing']['billing_last_name']['autocomplete']  = 'family-name';
		$fields['billing']['billing_phone']['label']             = __( 'Mobile number', 'eo-core' );
		$fields['billing']['billing_phone']['description']       = __( 'Only used to tell you about your order. Fictional numbers welcome.', 'eo-core' );
		$fields['billing']['billing_email']['description']       = __( 'No email will be sent: this is a demo.', 'eo-core' );
		$fields['billing']['billing_first_name']['priority']     = 10;
		$fields['billing']['billing_last_name']['priority']      = 20;
		$fields['billing']['billing_phone']['priority']          = 30;
		$fields['billing']['billing_email']['priority']          = 40;
		$fields['shipping']                                      = array();
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = __( 'Order notes', 'eo-core' );
			$fields['order']['order_comments']['placeholder'] = __( 'Allergies, cutlery, anything the kitchen should know', 'eo-core' );
		}
		return $fields;
	},
	20
);

// Address fields are gone; keep WooCommerce's internals happy with the store country.
add_filter(
	'woocommerce_checkout_posted_data',
	function ( $data ) {
		$data['billing_country'] = $data['billing_country'] ?? 'US';
		if ( '' === $data['billing_country'] ) {
			$data['billing_country'] = 'US';
		}
		return $data;
	}
);

// ---------------------------------------------------------------------------
// Pickup slots.
// ---------------------------------------------------------------------------

/**
 * Slot calculator with the restaurant's hours and settings.
 */
function eo_pickup_slots() {
	return new PickupSlots(
		eo_hours_by_weekday(),
		15,
		(int) get_option( 'eo_pickup_prep_minutes', 25 ),
		15,
		(int) get_option( 'eo_pickup_capacity', 8 ),
		3
	);
}

/**
 * Current time in the site timezone.
 */
function eo_now() {
	return new DateTimeImmutable( 'now', wp_timezone() );
}

/**
 * Orders per slot from today on.
 *
 * The slot is checked in PHP on purpose: under Playground (SQLite + HPOS) wc_get_orders() ignored the
 * meta_query and returned every order, which made every slot look full. Slots are offered at most
 * three days ahead, so orders created in the last four days are enough to scan.
 *
 * @return array<string,int>
 */
function eo_pickup_counts() {
	$today  = eo_now()->format( 'Y-m-d' );
	$ids    = wc_get_orders(
		array(
			'status'       => EO_ACTIVE_ORDER_STATUSES,
			'limit'        => -1,
			'return'       => 'ids',
			'date_created' => '>' . ( time() - 4 * DAY_IN_SECONDS ),
		)
	);
	$counts = array();
	foreach ( $ids as $id ) {
		$order = wc_get_order( $id );
		$slot  = $order ? (string) $order->get_meta( '_eo_pickup_slot' ) : '';
		if ( $slot && substr( $slot, 0, 10 ) >= $today ) {
			$counts[ $slot ] = ( $counts[ $slot ] ?? 0 ) + 1;
		}
	}
	return $counts;
}

/**
 * Orders already booked into one slot.
 *
 * @param string $slot "Y-m-d H:i".
 */
function eo_pickup_count( $slot ) {
	return eo_pickup_counts()[ $slot ] ?? 0;
}

/**
 * Does the cart hold food (gift-card-only carts need no pickup slot)?
 */
function eo_cart_needs_pickup() {
	if ( ! WC()->cart ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( ! ( function_exists( 'eo_is_gift_card' ) && eo_is_gift_card( $item['data'] ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Human label for a slot.
 *
 * @param string $slot "Y-m-d H:i".
 */
function eo_slot_label( $slot ) {
	$dt = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $slot, wp_timezone() );
	if ( ! $dt ) {
		return $slot;
	}
	$today = eo_now()->format( 'Y-m-d' );
	$day   = $dt->format( 'Y-m-d' ) === $today ? __( 'Today', 'eo-core' ) : wp_date( 'l', $dt->getTimestamp() );
	return $day . ', ' . wp_date( 'M j', $dt->getTimestamp() ) . ' · ' . wp_date( 'g:i a', $dt->getTimestamp() );
}

/**
 * The pickup slot select, grouped by day.
 */
function eo_render_pickup_field() {
	if ( ! eo_cart_needs_pickup() ) {
		return;
	}
	$slots    = eo_pickup_slots()->available( eo_now(), eo_pickup_counts() );
	$selected = isset( $_POST['eo_pickup_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['eo_pickup_slot'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$by_day   = array();
	foreach ( $slots as $s ) {
		$by_day[ $s['date'] ][] = $s;
	}
	?>
	<div class="pickup-field form-row validate-required" id="eo_pickup_slot_field">
		<label for="eo_pickup_slot"><?php esc_html_e( 'Pickup time', 'eo-core' ); ?>&nbsp;<abbr class="required" title="<?php esc_attr_e( 'required', 'eo-core' ); ?>">*</abbr></label>
		<?php if ( ! $slots ) : ?>
			<p class="pickup-field__empty"><?php esc_html_e( 'No pickup times are left in the next few days.', 'eo-core' ); ?></p>
		<?php else : ?>
			<select name="eo_pickup_slot" id="eo_pickup_slot" required aria-describedby="eo_pickup_slot-desc" data-pickup-slot>
				<option value=""><?php esc_html_e( 'Choose a 15-minute slot', 'eo-core' ); ?></option>
				<?php foreach ( $by_day as $date => $day_slots ) : ?>
					<optgroup label="<?php echo esc_attr( explode( ' · ', eo_slot_label( $day_slots[0]['value'] ) )[0] ); ?>">
						<?php foreach ( $day_slots as $s ) : ?>
							<?php
							$label = wp_date( 'g:i a', DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $s['value'], wp_timezone() )->getTimestamp() );
							if ( ! $s['available'] ) {
								$label .= ' ' . __( '(full)', 'eo-core' );
							} elseif ( $s['remaining'] <= 2 ) {
								/* translators: %d: orders left in slot */
								$label .= ' ' . sprintf( _n( '(%d left)', '(%d left)', $s['remaining'], 'eo-core' ), $s['remaining'] );
							}
							?>
							<option value="<?php echo esc_attr( $s['value'] ); ?>" <?php selected( $selected, $s['value'] ); ?> <?php disabled( ! $s['available'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>
		<p class="description" id="eo_pickup_slot-desc">
			<?php
			printf(
				/* translators: 1: prep minutes, 2: capacity */
				esc_html__( 'Food is ready at the start of your slot. The earliest slot is %1$d minutes away, and each slot takes %2$d orders.', 'eo-core' ),
				(int) get_option( 'eo_pickup_prep_minutes', 25 ),
				(int) eo_pickup_slots()->capacity()
			);
			?>
		</p>
	</div>
	<?php
}
add_action( 'woocommerce_before_order_notes', 'eo_render_pickup_field', 5 );

/**
 * Lock a slot while an order is being placed (unique option name = atomic insert).
 *
 * @param string $slot Slot.
 */
function eo_pickup_lock( $slot ) {
	$name = 'eo_lock_pickup_' . md5( $slot );
	for ( $i = 0; $i < 40; $i++ ) {
		if ( add_option( $name, time(), '', false ) ) {
			register_shutdown_function( fn() => delete_option( $name ) );
			return true;
		}
		$held = (int) get_option( $name );
		if ( $held && $held < time() - 30 ) {
			delete_option( $name ); // Stale lock from a crashed request.
		}
		usleep( 100000 );
		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
	return false;
}

add_action(
	'woocommerce_after_checkout_validation',
	function ( $data, $errors ) {
		if ( ! eo_cart_needs_pickup() ) {
			return;
		}
		$slot = isset( $_POST['eo_pickup_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['eo_pickup_slot'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $slot ) {
			$errors->add( 'eo_pickup_slot', __( 'Please choose a pickup time.', 'eo-core' ), array( 'id' => 'eo_pickup_slot' ) );
			return;
		}
		$slots = eo_pickup_slots();
		if ( ! $slots->isValid( $slot, eo_now() ) ) {
			$errors->add( 'eo_pickup_slot', __( 'That pickup time is no longer available. Please choose another.', 'eo-core' ), array( 'id' => 'eo_pickup_slot' ) );
			return;
		}
		if ( $errors->has_errors() ) {
			return;
		}
		if ( ! eo_pickup_lock( $slot ) ) {
			$errors->add( 'eo_pickup_slot', __( 'The kitchen is busy, please try again.', 'eo-core' ) );
			return;
		}
		if ( ! $slots->hasRoom( eo_pickup_count( $slot ) ) ) {
			$errors->add( 'eo_pickup_slot', __( 'That pickup slot is full. Please choose another time.', 'eo-core' ), array( 'id' => 'eo_pickup_slot' ) );
		}
		// The lock is released at shutdown, after the order has been saved.
	},
	10,
	2
);

add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$slot = isset( $_POST['eo_pickup_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['eo_pickup_slot'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $slot ) {
			$order->update_meta_data( '_eo_pickup_slot', $slot );
		}
		$order->update_meta_data( '_eo_demo_order', 'yes' );
	}
);

add_action(
	'woocommerce_admin_order_data_after_billing_address',
	function ( $order ) {
		$slot = $order->get_meta( '_eo_pickup_slot' );
		if ( $slot ) {
			echo '<p><strong>' . esc_html__( 'Pickup slot', 'eo-core' ) . ':</strong> ' . esc_html( eo_slot_label( $slot ) ) . '</p>';
		}
	}
);

// ---------------------------------------------------------------------------
// Emails: no customer email ever leaves the demo.
// ---------------------------------------------------------------------------

add_action(
	'woocommerce_email',
	function ( $mailer ) {
		foreach ( $mailer->emails as $email ) {
			if ( $email->is_customer_email() ) {
				add_filter( 'woocommerce_email_enabled_' . $email->id, '__return_false', 999 );
			}
		}
	}
);

// ---------------------------------------------------------------------------
// Order status page.
// ---------------------------------------------------------------------------

/**
 * Friendly status text.
 *
 * @param WC_Order $order Order.
 */
function eo_order_status_label( $order ) {
	$map = array(
		'pending'    => __( 'Waiting for confirmation', 'eo-core' ),
		'processing' => __( 'Received: the kitchen is preparing it', 'eo-core' ),
		'on-hold'    => __( 'Received', 'eo-core' ),
		'completed'  => __( 'Collected', 'eo-core' ),
		'cancelled'  => __( 'Cancelled', 'eo-core' ),
		'refunded'   => __( 'Refunded', 'eo-core' ),
		'failed'     => __( 'Not placed', 'eo-core' ),
	);
	return $map[ $order->get_status() ] ?? wc_get_order_status_name( $order->get_status() );
}

/**
 * Status lookup by order number + email (or a valid order key).
 *
 * @return WC_Order|null|false Order, null when not searched, false when not found.
 */
function eo_lookup_order() {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( empty( $_GET['order'] ) ) {
		return null;
	}
	$order = wc_get_order( absint( $_GET['order'] ) );
	if ( ! $order ) {
		return false;
	}
	$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
	$email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : '';
	// phpcs:enable
	if ( ( $key && hash_equals( $order->get_order_key(), $key ) ) || ( $email && 0 === strcasecmp( $order->get_billing_email(), $email ) ) ) {
		return $order;
	}
	return false;
}

/**
 * Order status URL for an order (uses the order key, so no email in the URL).
 *
 * @param WC_Order $order Order.
 */
function eo_order_status_url( $order ) {
	return add_query_arg(
		array(
			'order' => $order->get_id(),
			'key'   => $order->get_order_key(),
		),
		home_url( '/order-status/' )
	);
}
