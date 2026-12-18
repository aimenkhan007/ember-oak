<?php
/**
 * Responsive images from the theme's processed media (assets/img/*.webp).
 *
 * scripts/process-media.mjs writes assets/img/manifest.json:
 * { "dish-burrata": { "alt": "...", "widths": [480, 960, 1280], "ratio": 1 }, ... }
 *
 * @package EmberOak
 */

defined( 'ABSPATH' ) || exit;

/**
 * Image manifest.
 *
 * @return array<string, array<string, mixed>>
 */
function eo_image_manifest() {
	static $manifest = null;
	if ( null === $manifest ) {
		$file     = EO_THEME_DIR . '/assets/img/manifest.json';
		$manifest = file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}
	return $manifest;
}

/**
 * URL of one rendition.
 *
 * @param string $key   Image key.
 * @param int    $width Width.
 */
function eo_image_url( $key, $width = 960 ) {
	$m = eo_image_manifest()[ $key ] ?? null;
	if ( ! $m ) {
		return '';
	}
	$widths = $m['widths'];
	$pick   = end( $widths );
	foreach ( $widths as $w ) {
		if ( $w >= $width ) {
			$pick = $w;
			break;
		}
	}
	return EO_THEME_URI . "/assets/img/{$key}-{$pick}.webp";
}

/**
 * <img> with srcset, sizes, intrinsic dimensions and lazy loading.
 *
 * @param string               $key  Image key from the manifest.
 * @param array<string, mixed> $args sizes, class, loading, fetchpriority, alt.
 * @return string
 */
function eo_img( $key, $args = array() ) {
	$m = eo_image_manifest()[ $key ] ?? null;
	if ( ! $m ) {
		return '<span class="img-missing" aria-hidden="true"></span>';
	}
	$args   = wp_parse_args(
		$args,
		array(
			'sizes'         => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw',
			'class'         => '',
			'loading'       => 'lazy',
			'fetchpriority' => '',
			'alt'           => $m['alt'] ?? '',
		)
	);
	$srcset = array();
	foreach ( $m['widths'] as $w ) {
		$srcset[] = esc_url( EO_THEME_URI . "/assets/img/{$key}-{$w}.webp" ) . " {$w}w";
	}
	$mid   = $m['widths'][ min( 1, count( $m['widths'] ) - 1 ) ];
	$ratio = (float) ( $m['ratio'] ?? 1 );
	$attrs = array(
		'src'      => esc_url( EO_THEME_URI . "/assets/img/{$key}-{$mid}.webp" ),
		'srcset'   => implode( ', ', $srcset ),
		'sizes'    => $args['sizes'],
		'width'    => $mid,
		'height'   => (int) round( $mid / $ratio ),
		'alt'      => $args['alt'],
		'loading'  => $args['loading'],
		'decoding' => 'async',
	);
	if ( $args['class'] ) {
		$attrs['class'] = $args['class'];
	}
	if ( $args['fetchpriority'] ) {
		$attrs['fetchpriority'] = $args['fetchpriority'];
	}
	if ( 'eager' === $args['loading'] ) {
		unset( $attrs['loading'] );
	}
	$html = '<img';
	foreach ( $attrs as $name => $value ) {
		$html .= sprintf( ' %s="%s"', $name, esc_attr( (string) $value ) );
	}
	return $html . '>';
}
