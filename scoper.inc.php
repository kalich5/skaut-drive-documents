<?php
/**
 * PHP-Scoper configuration
 *
 * Prefixes all the runtime dependencies with `Sgdd\Vendor`, so they don't clash with other plugins.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

use Isolated\Symfony\Component\Finder\Finder;

/*
 * The runtime dependencies, read from the list of installed packages. Running `composer show --no-dev` instead isn't
 * reliable: when it doesn't return anything, every package including the development tools would be copied.
 */
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file, outside of WordPress.
$sgdd_installed    = json_decode( (string) file_get_contents( __DIR__ . '/vendor/composer/installed.json' ), true );
$sgdd_dev_packages = $sgdd_installed['dev-package-names'] ?? array();
$sgdd_dependencies = array_values(
	array_diff(
		array_column( $sgdd_installed['packages'] ?? array(), 'name' ),
		$sgdd_dev_packages
	)
);

if ( array() === $sgdd_dependencies ) {
	throw new RuntimeException( 'No runtime dependencies found in vendor/composer/installed.json, run composer install first.' );
}

$sgdd_finder = Finder::create()
	->files()
	->in( 'vendor' )
	->name( array( '*.php', 'LICENSE', 'LICENSE.txt', 'LICENSE.md', 'composer.json' ) )
	->notPath( '#/(tests?|docs?|examples?)/#i' )
	// The API services are added below, only Google Drive is needed.
	->notPath( '#^google/apiclient-services/#' );

$sgdd_finder->path(
	array_map(
		static fn ( string $dependency ): string => '#^' . preg_quote( $dependency, '#' ) . '/#',
		$sgdd_dependencies
	)
);

return array(
	'prefix'                  => 'Sgdd\\Vendor',
	'output-dir'              => 'build/scoped',
	'finders'                 => array(
		$sgdd_finder,
		// Only Google Drive out of the hundreds of Google API services (over 30 MB), whether or not Composer has removed the others.
		Finder::create()->files()->in( 'vendor/google/apiclient-services' )->depth( 0 )->name( array( 'autoload.php', 'LICENSE', 'composer.json' ) ),
		Finder::create()->files()->in( 'vendor/google/apiclient-services/src' )->depth( 0 )->name( 'Drive.php' ),
		Finder::create()->files()->in( 'vendor/google/apiclient-services/src/Drive' )->name( '*.php' ),
		Finder::create()->files()->in( '.' )->depth( 0 )->name( array( 'composer.json', 'composer.lock' ) ),
		Finder::create()->files()->in( 'vendor/composer' )->name( 'installed.json' ),
	),
	'expose-global-constants' => true,
	'expose-global-classes'   => false,
	'expose-global-functions' => false,
	'patchers'                => array(),
);
