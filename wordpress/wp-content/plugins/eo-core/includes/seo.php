<?php
/**
 * Titles, meta descriptions, Open Graph, robots.txt and sitemap tuning.
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

/** Pages that should never be indexed. */
const EO_NOINDEX_PAGES = array( 'pattern-library', 'manage-reservation', 'order-status', 'gift-card-print', 'cart', 'checkout', 'my-account' );

add_filter( 'document_title_separator', fn() => '·' );

add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_front_page() ) {
			$parts['title']   = 'Ember & Oak';
			$parts['tagline'] = 'Wood-fired restaurant (demo)';
		} elseif ( is_singular( 'eo_dish' ) ) {
			$dish           = eo_get_dish( get_queried_object_id() );
			$parts['title'] = $dish['name'] . ' · ' . $dish['course_name'];
		}
		return $parts;
	}
);

/**
 * Meta description for the current request.
 */
function eo_meta_description() {
	$default = 'Ember & Oak is a demo wood-fired restaurant and fictional brand. See the menu, book a table or order pickup.';
	if ( is_front_page() ) {
		$front = get_post( (int) get_option( 'page_on_front' ) );
		return $front && $front->post_excerpt ? $front->post_excerpt : $default;
	}
	if ( is_singular( 'eo_dish' ) ) {
		$dish = eo_get_dish( get_queried_object_id() );
		return sprintf( '%s (%s): %s %s. Demo restaurant, fictional brand.', $dish['name'], eo_price_plain( $dish['price'] ), $dish['story'], implode( ', ', $dish['dietary'] ) );
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post->post_excerpt ) {
			return $post->post_excerpt;
		}
		return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '…' ) ? wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '…' ) : $default;
	}
	return $default;
}

/**
 * Plain price.
 *
 * @param float $amount Amount.
 */
function eo_price_plain( $amount ) {
	return '$' . ( floor( (float) $amount ) === (float) $amount ? number_format( (float) $amount, 0 ) : number_format( (float) $amount, 2 ) );
}

/**
 * Social image for the current request.
 *
 * @return array{url:string,width:int,height:int}
 */
function eo_social_image() {
	$base = get_template_directory_uri() . '/assets/img/';
	if ( is_singular( 'eo_dish' ) ) {
		$dish = eo_get_dish( get_queried_object_id() );
		if ( $dish['image'] && function_exists( 'eo_image_url' ) ) {
			return array( 'url' => eo_image_url( $dish['image'], 800 ), 'width' => 800, 'height' => 800 );
		}
	}
	return array( 'url' => $base . 'og-default.jpg', 'width' => 1200, 'height' => 630 );
}

add_action(
	'wp_head',
	function () {
		$desc  = eo_meta_description();
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$img   = eo_social_image();
		$tags  = array(
			array( 'name', 'description', $desc ),
			array( 'property', 'og:site_name', 'Ember & Oak (demo)' ),
			array( 'property', 'og:type', is_singular( 'eo_dish' ) ? 'article' : 'website' ),
			array( 'property', 'og:title', $title ),
			array( 'property', 'og:description', $desc ),
			array( 'property', 'og:url', $url ),
			array( 'property', 'og:image', $img['url'] ),
			array( 'property', 'og:image:width', (string) $img['width'] ),
			array( 'property', 'og:image:height', (string) $img['height'] ),
			array( 'property', 'og:image:alt', 'Ember & Oak, demo restaurant, fictional brand' ),
			array( 'property', 'og:locale', 'en_US' ),
			array( 'name', 'twitter:card', 'summary_large_image' ),
			array( 'name', 'twitter:title', $title ),
			array( 'name', 'twitter:description', $desc ),
			array( 'name', 'twitter:image', $img['url'] ),
		);
		foreach ( $tags as $t ) {
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $t[0] ), esc_attr( $t[1] ), esc_attr( $t[2] ) );
		}
	},
	2
);

// Keep utility pages out of search.
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( is_page( EO_NOINDEX_PAGES ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);

add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		$lines = array( '', '# Ember & Oak (demo restaurant, fictional brand)' );
		foreach ( array( '/cart/', '/checkout/', '/my-account/', '/manage-reservation/', '/order-status/', '/gift-card-print/', '/pattern-library/', '/?s=' ) as $path ) {
			$lines[] = 'Disallow: ' . $path;
		}
		return rtrim( $output ) . "\n" . implode( "\n", $lines ) . "\n";
	},
	10,
	2
);

// Sitemap: pages and dishes only; products mirror dishes and utility pages are excluded.
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		unset( $types['product'], $types['post'] );
		return $types;
	}
);
add_filter( 'wp_sitemaps_taxonomies', fn() => array() );
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $post_type ) {
		if ( 'page' === $post_type ) {
			$exclude = array();
			foreach ( EO_NOINDEX_PAGES as $slug ) {
				$p = get_page_by_path( $slug );
				if ( $p ) {
					$exclude[] = $p->ID;
				}
			}
			$args['post__not_in'] = $exclude; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		}
		return $args;
	},
	10,
	2
);
