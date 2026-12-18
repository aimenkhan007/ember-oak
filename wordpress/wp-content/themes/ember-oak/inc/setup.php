<?php
/**
 * Theme setup: supports, menus, cleanup.
 *
 * @package EmberOak
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'ember-oak', EO_THEME_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'woocommerce' );
		remove_theme_support( 'core-block-patterns' );
		register_nav_menus(
			array(
				'primary' => __( 'Primary', 'ember-oak' ),
				'footer'  => __( 'Footer', 'ember-oak' ),
			)
		);
	}
);

// Pages get excerpts, used as meta descriptions.
add_action( 'init', fn() => add_post_type_support( 'page', 'excerpt' ) );

// Remove things the front end does not need.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

add_action(
	'wp_enqueue_scripts',
	function () {
		// Classic templates do not use block styles; keep the payload small.
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
	},
	100
);

/**
 * Body classes for page slugs and JS state.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_page() ) {
			$classes[] = 'page-slug-' . sanitize_html_class( get_post_field( 'post_name', get_queried_object_id() ) );
		}
		$classes[] = 'no-js';
		return $classes;
	}
);

/**
 * Primary navigation items. Used when no menu is assigned (the demo seeds none),
 * so the pattern library page never appears in navigation.
 *
 * @return array<int, array{label:string,url:string,slug:string}>
 */
function eo_nav_items() {
	$items = array(
		array( 'menu', __( 'Menu', 'ember-oak' ) ),
		array( 'order', __( 'Order pickup', 'ember-oak' ) ),
		array( 'events', __( 'Events', 'ember-oak' ) ),
		array( 'gift-cards', __( 'Gift cards', 'ember-oak' ) ),
		array( 'about', __( 'About', 'ember-oak' ) ),
		array( 'contact', __( 'Contact', 'ember-oak' ) ),
	);
	return array_map(
		fn( $i ) => array(
			'slug'  => $i[0],
			'label' => $i[1],
			'url'   => home_url( '/' . $i[0] . '/' ),
		),
		$items
	);
}

/**
 * Print a navigation list (assigned menu or the fallback list).
 *
 * @param string $location Menu location.
 * @param string $class    List class.
 */
function eo_nav( $location = 'primary', $class = 'nav-list' ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => $class,
				'depth'          => 1,
			)
		);
		return;
	}
	$current = is_page() ? get_post_field( 'post_name', get_queried_object_id() ) : '';
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( eo_nav_items() as $item ) {
		$aria = $current === $item['slug'] ? ' aria-current="page"' : '';
		printf( '<li><a href="%s"%s>%s</a></li>', esc_url( $item['url'] ), $aria, esc_html( $item['label'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</ul>';
}

// The pattern library is for visual QA only: keep it out of search engines and sitemaps.
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( is_page( array( 'pattern-library', 'manage-reservation', 'order-status', 'gift-card-print' ) ) || is_search() || is_404() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);
