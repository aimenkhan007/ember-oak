<?php
/**
 * Front-end assets built by Vite into dist/.
 *
 * main.css      global styles (render blocking, small)
 * main.js       global behaviour: nav drawer, cart drawer, magnetic button (module, deferred)
 * home.js       hero video, ember canvas, pinned story (GSAP loaded on demand), carousel, lightbox
 * menu.js       menu filters, dish modal, add to order
 *
 * @package EmberOak
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL and version for a built file.
 *
 * @param string $file File inside dist/.
 * @return array{0:string,1:string|false}
 */
function eo_dist( $file ) {
	$path = EO_THEME_DIR . '/dist/' . $file;
	return array( EO_THEME_URI . '/dist/' . $file, file_exists( $path ) ? (string) filemtime( $path ) : EO_THEME_VERSION );
}

/**
 * Is this a page that lists dishes and needs the menu script?
 */
function eo_is_menu_context() {
	return is_page( array( 'menu', 'order' ) ) || is_singular( 'eo_dish' );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		list( $css, $ver ) = eo_dist( 'main.css' );
		wp_enqueue_style( 'ember-oak', $css, array(), $ver );

		list( $js, $ver ) = eo_dist( 'main.js' );
		wp_enqueue_script_module( 'ember-oak-main', $js, array(), $ver );

		if ( is_front_page() ) {
			list( $js, $ver ) = eo_dist( 'home.js' );
			wp_enqueue_script_module( 'ember-oak-home', $js, array(), $ver );
		}
		if ( eo_is_menu_context() || is_front_page() ) {
			list( $js, $ver ) = eo_dist( 'menu.js' );
			wp_enqueue_script_module( 'ember-oak-menu', $js, array(), $ver );
		}
	}
);

// Preload the two self-hosted fonts (the @font-face rules come from theme.json).
add_action(
	'wp_head',
	function () {
		foreach ( array( 'dm-serif-display-latin-400.woff2', 'manrope-latin-wght.woff2' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( EO_THEME_URI . '/assets/fonts/' . $font ) );
		}
	},
	1
);

// Runtime data for the scripts (no inline JS, just JSON).
add_action(
	'wp_footer',
	function () {
		$data = array(
			'restUrl'   => esc_url_raw( rest_url() ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),
			'cartNonce' => wp_create_nonce( 'eo-cart' ),
			'ajaxUrl'   => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
			'cartUrl'   => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
			'checkout'  => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '',
			'currency'  => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '$',
		);
		echo '<script id="eo-data" type="application/json">' . wp_json_encode( $data ) . '</script>' . "\n";
	},
	1
);

// Remove the no-js class as early as possible (tiny inline, runs before paint).
add_action(
	'wp_head',
	function () {
		echo "<script>document.documentElement.classList.add('js');document.addEventListener('DOMContentLoaded',function(){document.body.classList.remove('no-js')});</script>\n";
	},
	0
);
