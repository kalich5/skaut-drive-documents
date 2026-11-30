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

// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec
exec( 'composer show --no-dev --name-only', $sgdd_dependencies );

$sgdd_finder = Finder::create()
	->files()
	->in( 'vendor' )
	->name( array( '*.php', 'LICENSE', 'LICENSE.txt', 'LICENSE.md', 'composer.json' ) )
	->notPath( '#/(tests?|docs?|examples?)/#i' );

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
		Finder::create()->files()->in( '.' )->depth( 0 )->name( array( 'composer.json', 'composer.lock' ) ),
		Finder::create()->files()->in( 'vendor/composer' )->name( 'installed.json' ),
	),
	'expose-global-constants' => true,
	'expose-global-classes'   => false,
	'expose-global-functions' => false,
	'patchers'                => array(),
);
