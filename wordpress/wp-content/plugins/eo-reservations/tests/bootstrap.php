<?php
/**
 * Test bootstrap: pure PHP, no WordPress.
 */

$autoload = __DIR__ . '/../vendor/autoload.php';
if ( file_exists( $autoload ) ) {
	require $autoload;
}
spl_autoload_register(
	function ( $class ) {
		$map = array(
			'EO\\Reservations\\Tests\\' => __DIR__ . '/',
			'EO\\Reservations\\'        => __DIR__ . '/../src/',
		);
		foreach ( $map as $prefix => $dir ) {
			if ( str_starts_with( $class, $prefix ) ) {
				$file = $dir . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				if ( file_exists( $file ) ) {
					require $file;
				}
				return;
			}
		}
	}
);
