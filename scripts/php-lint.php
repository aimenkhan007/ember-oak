<?php
// Syntax check every PHP file of the theme and plugins with nikic/php-parser (installed with PHPUnit).
require '/repo/wordpress/wp-content/plugins/eo-reservations/vendor/autoload.php';

$parser = ( new PhpParser\ParserFactory() )->createForNewestSupportedVersion();
$roots  = array(
	'/repo/wordpress/wp-content/themes/ember-oak',
	'/repo/wordpress/wp-content/plugins/eo-core',
	'/repo/wordpress/wp-content/plugins/eo-reservations',
);
$count  = 0;
$errors = 0;
foreach ( $roots as $root ) {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $file ) {
		$path = $file->getPathname();
		if ( 'php' !== $file->getExtension() || str_contains( $path, '/vendor/' ) || str_contains( $path, '/node_modules/' ) ) {
			continue;
		}
		++$count;
		try {
			$parser->parse( file_get_contents( $path ) );
		} catch ( PhpParser\Error $e ) {
			++$errors;
			echo 'ERROR ' . str_replace( '/repo/', '', $path ) . ': ' . $e->getMessage() . "\n";
		}
	}
}
echo "PHP lint: {$count} files, {$errors} errors\n";
exit( $errors ? 1 : 0 );
