<?php
/**
 * Template helpers.
 *
 * @package EmberOak
 */

defined( 'ABSPATH' ) || exit;

/**
 * Restaurant details. eo-core owns the data; the theme falls back to the same values.
 *
 * @return array<string, mixed>
 */
function eo_restaurant() {
	if ( function_exists( 'eo_info' ) ) {
		return eo_info();
	}
	return array(
		'name'          => 'Ember & Oak',
		'street'        => '14 Cinder Row',
		'city'          => 'Harrow Bay',
		'postcode'      => '00000',
		'phone'         => '+1-555-014-2380',
		'phone_display' => '(555) 014-2380',
		'email'         => 'hello@ember-oak.example',
		'map_url'       => 'https://www.openstreetmap.org/search?query=14%20Cinder%20Row%2C%20Harrow%20Bay',
		'hours'         => array(
			'mon' => null,
			'tue' => array( '17:00', '22:00' ),
			'wed' => array( '17:00', '22:00' ),
			'thu' => array( '17:00', '22:00' ),
			'fri' => array( '17:00', '23:00' ),
			'sat' => array( '12:00', '23:00' ),
			'sun' => array( '12:00', '21:00' ),
		),
	);
}

/**
 * Format 24h "17:00" for display.
 *
 * @param string $time Time.
 */
function eo_format_time( $time ) {
	$ts = strtotime( '2000-01-01 ' . $time );
	return $ts ? wp_date( 'g:i a', $ts, new DateTimeZone( 'UTC' ) ) : $time;
}

/**
 * Opening hours as a definition list. Consecutive days with the same hours are grouped.
 *
 * @param string $class Extra class.
 */
function eo_hours_list( $class = '' ) {
	$labels = array(
		'mon' => __( 'Monday', 'ember-oak' ),
		'tue' => __( 'Tuesday', 'ember-oak' ),
		'wed' => __( 'Wednesday', 'ember-oak' ),
		'thu' => __( 'Thursday', 'ember-oak' ),
		'fri' => __( 'Friday', 'ember-oak' ),
		'sat' => __( 'Saturday', 'ember-oak' ),
		'sun' => __( 'Sunday', 'ember-oak' ),
	);
	$groups = array();
	foreach ( eo_restaurant()['hours'] as $day => $range ) {
		$value = $range ? eo_format_time( $range[0] ) . ' – ' . eo_format_time( $range[1] ) : __( 'Closed', 'ember-oak' );
		$last  = count( $groups ) - 1;
		if ( $last >= 0 && $groups[ $last ]['value'] === $value ) {
			$groups[ $last ]['to'] = $labels[ $day ];
		} else {
			$groups[] = array(
				'from'  => $labels[ $day ],
				'to'    => null,
				'value' => $value,
			);
		}
	}
	echo '<dl class="hours ' . esc_attr( $class ) . '">';
	foreach ( $groups as $g ) {
		$days = $g['to'] ? $g['from'] . ' – ' . $g['to'] : $g['from'];
		printf( '<div class="hours__row"><dt>%s</dt><dd>%s</dd></div>', esc_html( $days ), esc_html( $g['value'] ) );
	}
	echo '</dl>';
}

/**
 * Address block.
 */
function eo_address() {
	$r = eo_restaurant();
	printf(
		'<address class="address"><span>%1$s</span><span>%2$s %3$s</span><a href="tel:%4$s">%5$s</a><a href="mailto:%6$s">%6$s</a></address>',
		esc_html( $r['street'] ),
		esc_html( $r['city'] ),
		esc_html( $r['postcode'] ),
		esc_attr( $r['phone'] ),
		esc_html( $r['phone_display'] ),
		esc_html( $r['email'] )
	);
}

/**
 * The demo label required on every page.
 *
 * @param string $extra Optional extra sentence.
 */
function eo_demo_notice( $extra = '' ) {
	printf(
		'<p class="demo-notice"><span class="demo-notice__tag">%s</span> %s</p>',
		esc_html__( 'Demo restaurant, fictional brand.', 'ember-oak' ),
		esc_html( $extra )
	);
}

/**
 * The attribution line, used exactly as written in the plan.
 */
function eo_attribution() {
	return 'Independent demo inspired by restaurant and e-commerce sites I have built. Fictional restaurant and data.';
}

/**
 * Price formatting without WooCommerce markup.
 *
 * @param float $amount Amount.
 */
function eo_price( $amount ) {
	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '$';
	$amount = (float) $amount;
	return $symbol . ( floor( $amount ) === $amount ? number_format( $amount, 0 ) : number_format( $amount, 2 ) );
}

/**
 * Inner page header with optional background image.
 *
 * @param string      $title Title.
 * @param string      $lead  Lead paragraph.
 * @param string|null $image Image key.
 */
function eo_page_header( $title, $lead = '', $image = null ) {
	?>
	<header class="page-hero<?php echo $image ? ' page-hero--image' : ''; ?>">
		<?php if ( $image ) : ?>
			<div class="page-hero__media" aria-hidden="true"><?php echo eo_img( $image, array( 'sizes' => '100vw', 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
		<div class="page-hero__inner container">
			<?php eo_breadcrumbs(); ?>
			<h1 class="page-hero__title"><?php echo esc_html( $title ); ?></h1>
			<?php if ( $lead ) : ?>
				<p class="page-hero__lead"><?php echo esc_html( $lead ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<?php
}

/**
 * Visible breadcrumbs (the JSON-LD version is printed by eo-core from the same trail).
 */
function eo_breadcrumbs() {
	if ( is_front_page() || ! function_exists( 'eo_breadcrumb_trail' ) ) {
		return;
	}
	$trail = eo_breadcrumb_trail();
	if ( count( $trail ) < 2 ) {
		return;
	}
	echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'ember-oak' ) . '"><ol>';
	foreach ( $trail as $i => $crumb ) {
		$is_last = count( $trail ) - 1 === $i;
		if ( $is_last ) {
			printf( '<li><span aria-current="page">%s</span></li>', esc_html( $crumb['name'] ) );
		} else {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $crumb['url'] ), esc_html( $crumb['name'] ) );
		}
	}
	echo '</ol></nav>';
}

/**
 * Sample reviews (fictional, labelled as sample content).
 *
 * @return array<int, array{quote:string,name:string}>
 */
function eo_sample_reviews() {
	return array(
		array(
			'quote' => 'The octopus came out still crackling from the grill. We booked again before dessert arrived.',
			'name'  => 'Sample guest A.',
		),
		array(
			'quote' => 'Ordered pickup an hour before dinner, collected right on the slot, still warm at home.',
			'name'  => 'Sample guest B.',
		),
		array(
			'quote' => 'Dark, warm, a little smoky in the best way. The aubergine is the dish I keep thinking about.',
			'name'  => 'Sample guest C.',
		),
	);
}

/**
 * Spice level as accessible text plus icons.
 *
 * @param int $level 0–3.
 */
function eo_spice_badge( $level ) {
	$level = (int) $level;
	if ( $level < 1 ) {
		return '';
	}
	$labels = array( 1 => __( 'Mild heat', 'ember-oak' ), 2 => __( 'Medium heat', 'ember-oak' ), 3 => __( 'Hot', 'ember-oak' ) );
	return sprintf(
		'<span class="spice" title="%1$s"><span aria-hidden="true">%2$s</span><span class="screen-reader-text">%1$s</span></span>',
		esc_attr( $labels[ min( 3, $level ) ] ),
		str_repeat( '🌶', min( 3, $level ) )
	);
}
