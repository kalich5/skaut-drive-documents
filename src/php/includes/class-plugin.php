<?php
/**
 * Contains the Plugin class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use Sgdd\Admin\Admin;
use Sgdd\Admin\Dashboard;
use Sgdd\Admin\Network_Settings_Page;
use Sgdd\Blocks\Blocks;
use Sgdd\Rest\Public_Rest_Controller;
use Sgdd\Rest\Rest_Controller;

/**
 * Wires all the parts of the plugin into WordPress.
 */
final class Plugin {

	/**
	 * Registers all the hooks of the plugin.
	 */
	public static function init(): void {
		register_activation_hook( SGDD_FILE, array( self::class, 'activate' ) );
		add_action( 'init', array( self::class, 'load_textdomain' ), 0 );
		add_action( 'init', array( Options::class, 'init' ), 1 );
		add_action( 'init', array( Blocks::class, 'register' ) );
		add_action( 'rest_api_init', array( Rest_Controller::class, 'register_routes' ) );
		add_action( 'rest_api_init', array( Public_Rest_Controller::class, 'register_routes' ) );
		Network::init();
		Network_Settings_Page::init();
		File_Proxy::init();
		Admin::init();
		Dashboard::init();
	}

	/**
	 * Checks that the server has everything the plugin needs.
	 *
	 * WordPress itself checks the required versions of PHP and WordPress from the plugin header.
	 */
	public static function activate(): void {
		$missing = self::missing_php_extensions();

		if ( array() !== $missing ) {
			deactivate_plugins( plugin_basename( SGDD_FILE ) );
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: A list of PHP extensions */
						__( 'Skaut Drive Documents needs these PHP extensions, which this server lacks: %s.', 'skaut-drive-documents' ),
						implode( ', ', $missing )
					)
				)
			);
		}

		set_transient( 'sgdd_activation_notice', true, 30 );
	}

	/**
	 * Loads the translations bundled with the plugin.
	 *
	 * Translations from WordPress.org, if any, take precedence.
	 */
	public static function load_textdomain(): void {
		// WordPress itself only loads translations from wp-content/languages, so the ones bundled in the plugin need this.
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
		load_plugin_textdomain( 'skaut-drive-documents', false, dirname( plugin_basename( SGDD_FILE ) ) . '/languages' );
	}

	/**
	 * Returns the directory with the translations bundled with the plugin.
	 */
	public static function languages_dir(): string {
		return SGDD_DIR . '/languages';
	}

	/**
	 * Returns the URL of a file in the plugin directory.
	 *
	 * @param string $path The path relative to the plugin directory.
	 */
	public static function url( string $path ): string {
		return plugins_url( $path, SGDD_FILE );
	}

	/**
	 * Returns the link to the plugin documentation in the language of the site, if possible.
	 */
	public static function help_link(): string {
		return 'https://napoveda.skaut.cz/dobryweb/' . substr( get_locale(), 0, 2 ) . '-skaut-google-drive-documents';
	}

	/**
	 * Returns the PHP extensions the plugin needs which are not available.
	 *
	 * @return list<string> The names of the missing extensions.
	 */
	private static function missing_php_extensions(): array {
		$missing = array();

		foreach ( array( 'ctype', 'json', 'mbstring' ) as $extension ) {
			if ( ! extension_loaded( $extension ) ) {
				$missing[] = $extension;
			}
		}

		if ( ! function_exists( 'curl_exec' ) && ! extension_loaded( 'openssl' ) ) {
			$missing[] = 'curl';
		}

		return $missing;
	}
}
