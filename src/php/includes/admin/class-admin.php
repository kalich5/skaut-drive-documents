<?php
/**
 * Contains the Admin class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Admin;

use Sgdd\Drive;
use Sgdd\Google_Client;
use Sgdd\Network;
use Sgdd\Options;
use Sgdd\Plugin;

/**
 * Registers the settings pages, handles their actions and shows admin notices.
 */
final class Admin {

	/**
	 * Registers all the admin hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ) );
		add_action( 'admin_init', array( Basic_Settings_Page::class, 'register' ) );
		add_action( 'admin_init', array( Advanced_Settings_Page::class, 'register' ) );
		add_action( 'admin_init', array( self::class, 'handle_action' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'admin_notices', array( self::class, 'notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SGDD_FILE ), array( self::class, 'action_links' ) );
	}

	/**
	 * Adds the settings pages to the admin menu.
	 */
	public static function add_menu(): void {
		add_menu_page(
			__( 'Google Drive documents', 'skaut-drive-documents' ),
			__( 'Google Drive documents', 'skaut-drive-documents' ),
			'manage_options',
			Basic_Settings_Page::SLUG,
			array( Basic_Settings_Page::class, 'html' ),
			Plugin::url( 'admin/icon.png' )
		);
		add_submenu_page(
			Basic_Settings_Page::SLUG,
			__( 'Basic options', 'skaut-drive-documents' ),
			__( 'Basic options', 'skaut-drive-documents' ),
			'manage_options',
			Basic_Settings_Page::SLUG,
			array( Basic_Settings_Page::class, 'html' )
		);
		add_submenu_page(
			Basic_Settings_Page::SLUG,
			__( 'Advanced options', 'skaut-drive-documents' ),
			__( 'Advanced options', 'skaut-drive-documents' ),
			'manage_options',
			Advanced_Settings_Page::SLUG,
			array( Advanced_Settings_Page::class, 'html' )
		);
	}

	/**
	 * Handles the OAuth and cache actions of the settings pages.
	 */
	public static function handle_action(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The nonces are checked below, the OAuth redirect comes from Google.
		$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		// phpcs:enable

		if ( '' === $action || ! in_array( $page, array( Basic_Settings_Page::SLUG, Advanced_Settings_Page::SLUG ), true ) || ! self::can_run( $action ) ) {
			return;
		}

		$handlers = array(
			'oauth_grant'    => array( OAuth::class, 'grant_redirect' ),
			'oauth_redirect' => array( OAuth::class, 'grant_return' ),
			'oauth_revoke'   => array( OAuth::class, 'revoke' ),
			'clear_cache'    => array( self::class, 'clear_cache' ),
		);

		if ( ! isset( $handlers[ $action ] ) ) {
			return;
		}

		// The redirect back from Google is protected by the OAuth state instead of a nonce.
		if ( 'oauth_redirect' !== $action ) {
			check_admin_referer( $action );
		}

		call_user_func( $handlers[ $action ] );
	}

	/**
	 * Clears the cache and redirects back to the advanced settings.
	 */
	public static function clear_cache(): never {
		Drive::clear_cache();
		add_settings_error( 'general', 'cache_cleared', __( 'The cache has been cleared.', 'skaut-drive-documents' ), 'success' );
		set_transient( 'settings_errors', get_settings_errors(), 30 );
		wp_safe_redirect( admin_url( 'admin.php?page=sgdd_advanced&settings-updated=true' ) );
		exit;
	}

	/**
	 * Enqueues the scripts and styles of the settings pages.
	 *
	 * @param string $hook The current admin page.
	 */
	public static function enqueue( string $hook ): void {
		$pages = array( Basic_Settings_Page::SLUG, Advanced_Settings_Page::SLUG, Network_Settings_Page::SLUG );

		if ( array() === array_filter( $pages, static fn ( string $page ): bool => str_ends_with( $hook, 'page_' . $page ) ) ) {
			return;
		}

		$asset_file = SGDD_DIR . '/build/admin/root-selection.asset.php';
		$asset      = is_readable( $asset_file ) ? require $asset_file : array(
			'dependencies' => array(),
			'version'      => SGDD_VERSION,
		);

		wp_enqueue_style( 'sgdd-admin', Plugin::url( 'build/admin/root-selection.css' ), array(), $asset['version'] );

		if ( ! str_ends_with( $hook, 'page_' . Basic_Settings_Page::SLUG ) || ! Google_Client::is_authorized() || ! Network::can_edit_connection() ) {
			return;
		}

		wp_enqueue_script( 'sgdd-root-selection', Plugin::url( 'build/admin/root-selection.js' ), $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'sgdd-root-selection', 'skaut-drive-documents', Plugin::languages_dir() );
		wp_add_inline_script(
			'sgdd-root-selection',
			'window.sgddRootSelection = ' . wp_json_encode(
				array(
					'path'  => Options::$root_path->get(),
					'field' => Options::$root_path->get_name(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Shows the notice after activation and when the plugin is not configured.
	 */
	public static function notices(): void {
		if ( ! current_user_can( Network::connection_capability() ) ) {
			return;
		}

		if ( false === get_transient( 'sgdd_activation_notice' ) && ( Google_Client::is_authorized() || 'plugins' !== get_current_screen()?->id ) ) {
			return;
		}

		delete_transient( 'sgdd_activation_notice' );
		echo '<div class="notice notice-info is-dismissible"><p>';
		printf(
			/* translators: 1: Start of a link to the settings 2: End of the link to the settings 3: Start of a help link 4: End of the help link */
			esc_html__( 'Skaut Drive Documents needs to be %1$sconfigured%2$s before it can be used. See the %3$sdocumentation%4$s for more information.', 'skaut-drive-documents' ),
			'<a href="' . esc_url( Network::settings_url() ) . '">',
			'</a>',
			'<a href="' . esc_url( Plugin::help_link() ) . '" target="_blank" rel="noopener">',
			'</a>'
		);
		echo '</p></div>';
	}

	/**
	 * Adds a link to the settings to the plugin list.
	 *
	 * @param array<string> $links The links.
	 *
	 * @return array<string>
	 */
	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=sgdd_basic' ) ) . '">' . esc_html__( 'Settings', 'skaut-drive-documents' ) . '</a>' );

		return $links;
	}

	/**
	 * Returns whether the current user can run an action of the settings pages.
	 *
	 * The connection is changed only where it is set: on the site, or on the main site by a super admin in the shared mode of a network.
	 *
	 * @param string $action The action.
	 */
	private static function can_run( string $action ): bool {
		return str_starts_with( $action, 'oauth_' ) ? Network::can_edit_connection() : current_user_can( 'manage_options' );
	}
}
