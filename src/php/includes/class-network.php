<?php
/**
 * Contains the Network class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

/**
 * The settings of a multisite network: each site connects to Google Drive on its own, or all the sites share one connection.
 *
 * In the shared mode, the connection to Google Drive, the root folder and the cache generation are stored as network options. The filters below redirect reading and writing of these options there, so the rest of the plugin keeps using the normal option functions. The shared settings are edited on the settings page of the main site, by super admins only.
 */
final class Network {

	public const MODE_OPTION = 'sgdd_network_mode';

	public const MODE_SITE = 'site';

	public const MODE_SHARED = 'shared';

	/**
	 * The options shared by all sites in the shared mode.
	 *
	 * @var list<string>
	 */
	public const SHARED_OPTIONS = array( 'sgdd_client_id', 'sgdd_client_secret', 'sgdd_access_token', 'sgdd_root_path', 'sgdd_cache_generation' );

	/**
	 * Registers the hooks.
	 */
	public static function init(): void {
		foreach ( self::SHARED_OPTIONS as $option ) {
			add_filter( 'pre_option_' . $option, array( self::class, 'pre_get' ), 10, 2 );
			add_filter( 'option_' . $option, array( self::class, 'filter_get' ), 10, 2 );
			add_filter( 'pre_update_option_' . $option, array( self::class, 'pre_update' ), 10, 3 );
		}

		add_filter( 'option_page_capability_sgdd_basic', array( self::class, 'connection_capability' ) );
	}

	/**
	 * Returns whether the plugin is activated for the whole network.
	 */
	public static function is_network_active(): bool {
		if ( ! is_multisite() ) {
			return false;
		}

		$plugins = get_site_option( 'active_sitewide_plugins', array() );

		return is_array( $plugins ) && isset( $plugins[ plugin_basename( SGDD_FILE ) ] );
	}

	/**
	 * Returns the mode chosen in the network settings.
	 */
	public static function mode(): string {
		return self::MODE_SHARED === get_site_option( self::MODE_OPTION, self::MODE_SITE ) ? self::MODE_SHARED : self::MODE_SITE;
	}

	/**
	 * Returns whether all the sites of the network share one connection to Google Drive.
	 */
	public static function is_shared(): bool {
		return self::is_network_active() && self::MODE_SHARED === self::mode();
	}

	/**
	 * Changes the mode.
	 *
	 * When switching to the shared mode for the first time, the settings of the main site become the shared ones, so a network which used the plugin on the main site stays connected.
	 *
	 * @param string $mode The mode, `site` or `shared`.
	 */
	public static function set_mode( string $mode ): void {
		$mode = self::MODE_SHARED === $mode ? self::MODE_SHARED : self::MODE_SITE;

		if ( self::MODE_SHARED === $mode && self::MODE_SHARED !== self::mode() && false === get_site_option( 'sgdd_access_token', false ) ) {
			self::copy_main_site_settings();
		}

		update_site_option( self::MODE_OPTION, $mode );
	}

	/**
	 * Returns the capability needed to change the connection to Google Drive and the root folder.
	 */
	public static function connection_capability(): string {
		return self::is_shared() ? 'manage_network_options' : 'manage_options';
	}

	/**
	 * Returns whether the current user can change the connection to Google Drive and the root folder on this site.
	 */
	public static function can_edit_connection(): bool {
		return current_user_can( self::connection_capability() ) && ( ! self::is_shared() || is_main_site() );
	}

	/**
	 * Returns the URL of the page where the connection to Google Drive is set.
	 */
	public static function settings_url(): string {
		return self::is_shared() ? get_admin_url( get_main_site_id(), 'admin.php?page=sgdd_basic' ) : admin_url( 'admin.php?page=sgdd_basic' );
	}

	/**
	 * Deletes an option, the shared one in the shared mode.
	 *
	 * WordPress only runs the hooks of `delete_option()` for options stored on the site, so this can't be done with a filter.
	 *
	 * @param string $option The name of the option.
	 */
	public static function delete_option( string $option ): void {
		if ( self::is_shared() && in_array( $option, self::SHARED_OPTIONS, true ) ) {
			delete_site_option( $option );
		}

		delete_option( $option );
	}

	/**
	 * Returns the shared value of an option in the shared mode, before WordPress reads the option of the site.
	 *
	 * @param mixed  $pre The value to return instead of the option, false to read the option.
	 * @param string $option The name of the option.
	 */
	public static function pre_get( mixed $pre, string $option ): mixed {
		return self::is_shared() ? get_site_option( $option, false ) : $pre;
	}

	/**
	 * Replaces the value of an option stored on the site by the shared one in the shared mode.
	 *
	 * This covers an option which is stored on the site, but not shared: `pre_get()` can't return false.
	 *
	 * @param mixed  $value The value of the option.
	 * @param string $option The name of the option.
	 */
	public static function filter_get( mixed $value, string $option ): mixed {
		return self::is_shared() ? get_site_option( $option, false ) : $value;
	}

	/**
	 * Stores the shared value of an option in the shared mode instead of the value of the site.
	 *
	 * @param mixed  $value The new value.
	 * @param mixed  $old_value The old value.
	 * @param string $option The name of the option.
	 */
	public static function pre_update( mixed $value, mixed $old_value, string $option ): mixed {
		if ( ! self::is_shared() ) {
			return $value;
		}

		update_site_option( $option, $value );

		// Returning the old value makes WordPress skip storing the option on the site.
		return $old_value;
	}

	/**
	 * Copies the connection of the main site to the shared settings.
	 */
	private static function copy_main_site_settings(): void {
		switch_to_blog( get_main_site_id() );

		foreach ( self::SHARED_OPTIONS as $option ) {
			// The mode isn't shared yet, so these are the options of the main site.
			$value = get_option( $option, false );

			if ( false !== $value ) {
				update_site_option( $option, $value );
			}
		}

		restore_current_blog();
	}
}
