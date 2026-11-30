/**
 * Assembles the plugin in `dist/`: copies the PHP code and the readme, and adds the dependencies prefixed by PHP-Scoper.
 */
import { execFileSync } from 'node:child_process';
import {
	cpSync,
	existsSync,
	mkdirSync,
	readdirSync,
	rmSync,
	statSync,
	writeFileSync,
} from 'node:fs';
import { join } from 'node:path';

const scoper = process.env.PHP_SCOPER ?? 'vendor/bin/php-scoper';
const run = ( command, args, options = {} ) =>
	execFileSync( command, args, { stdio: 'inherit', ...options } );

mkdirSync( 'dist', { recursive: true } );
cpSync( 'src/php', 'dist', { recursive: true } );
cpSync( 'src/txt/readme.txt', 'dist/readme.txt' );
cpSync( 'LICENSE', 'dist/license.txt' );
cpSync( 'src/png/icon.png', 'dist/admin/icon.png' );

// The translations bundled with the plugin, compiled from languages/*.po.
rmSync( 'dist/languages', { recursive: true, force: true } );
mkdirSync( 'dist/languages', { recursive: true } );
run( 'node', [ 'scripts/i18n.mjs', 'compile' ] );

// Prefix the runtime dependencies.
rmSync( 'build/scoped', { recursive: true, force: true } );
run( scoper, [
	'add-prefix',
	'--force',
	'--quiet',
	'--config=scoper.inc.php',
] );
run( 'composer', [
	'dump-autoload',
	'--working-dir=build/scoped',
	'--classmap-authoritative',
	'--no-dev',
	'--no-scripts',
	'--no-plugins',
] );

rmSync( 'dist/vendor', { recursive: true, force: true } );
cpSync( 'build/scoped/vendor', 'dist/vendor', {
	recursive: true,
	// Composer's own autoloader is not used, see sgdd-autoload.php.
	filter: ( source ) =>
		! /vendor[\\/](autoload\.php|scoper-autoload\.php|composer[\\/](?!autoload_(classmap|files)\.php$|LICENSE$).+)$/.test(
			source
		),
} );

writeFileSync(
	'dist/vendor/sgdd-autoload.php',
	`<?php
/**
 * Autoloads the prefixed dependencies of the plugin.
 *
 * Composer's own autoloader is not used, so that it can't clash with the autoloaders of other plugins.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

spl_autoload_register(
	static function ( string $class_name ): void {
		static $class_map = null;

		if ( ! str_starts_with( $class_name, 'Sgdd\\\\Vendor\\\\' ) ) {
			return;
		}

		$class_map ??= require __DIR__ . '/composer/autoload_classmap.php';

		if ( isset( $class_map[ $class_name ] ) ) {
			require $class_map[ $class_name ];
		}
	}
);

// The class aliases of the Google API client are not needed and could clash with other plugins.
foreach ( require __DIR__ . '/composer/autoload_files.php' as $sgdd_file ) {
	if ( ! str_contains( $sgdd_file, 'apiclient/src/aliases.php' ) && ! str_contains( $sgdd_file, 'apiclient-services/autoload.php' ) ) {
		require_once $sgdd_file;
	}
}
`
);

if ( ! existsSync( 'dist/vendor/composer/autoload_classmap.php' ) ) {
	throw new Error( 'The autoloader of the dependencies was not generated.' );
}

// The prefixed dependencies are about 5 MB. Much more means that something unneeded got in, e.g. all the Google API services.
const MAX_VENDOR_MB = 10;
const size = ( path ) =>
	statSync( path ).isDirectory()
		? readdirSync( path ).reduce(
				( total, name ) => total + size( join( path, name ) ),
				0
			)
		: statSync( path ).size;
const vendorMb = size( 'dist/vendor' ) / 1024 / 1024;
if ( vendorMb > MAX_VENDOR_MB ) {
	throw new Error(
		`dist/vendor has ${ vendorMb.toFixed(
			1
		) } MB, more than the expected ${ MAX_VENDOR_MB } MB.`
	);
}
