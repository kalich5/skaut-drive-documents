<?php
/**
 * Contains the Network_Settings_Page class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Admin;

use Sgdd\Google_Client;
use Sgdd\Network;
use Sgdd\Plugin;

/**
 * The settings page in the network administration, for choosing whether the sites share one connection to Google Drive.
 *
 * It is only shown when the plugin is activated for the whole network.
 */
final class Network_Settings_Page {

	public const SLUG = 'sgdd_network';

	/**
	 * Registers the hooks.
	 */
	public static function init(): void {
		add_action( 'network_admin_menu', array( self::class, 'add_menu' ) );
		add_action( 'network_admin_edit_' . self::SLUG, array( self::class, 'save' ) );
		add_filter( 'network_admin_plugin_action_links_' . plugin_basename( SGDD_FILE ), array( self::class, 'action_links' ) );
	}

	/**
	 * Adds the page to the Settings menu of the network administration.
	 */
	public static function add_menu(): void {
		if ( ! Network::is_network_active() ) {
			return;
		}

		add_submenu_page(
			'settings.php',
			__( 'Google Drive documents', 'skaut-drive-documents' ),
			__( 'Google Drive documents', 'skaut-drive-documents' ),
			'manage_network_options',
			self::SLUG,
			array( self::class, 'html' )
		);
	}

	/**
	 * Adds a link to the page to the plugin list of the network.
	 *
	 * @param array<string> $links The links.
	 *
	 * @return array<string>
	 */
	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( network_admin_url( 'settings.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'skaut-drive-documents' ) . '</a>' );

		return $links;
	}

	/**
	 * Renders the page.
	 */
	public static function html(): void {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			return;
		}

		$mode = Network::mode();

		echo '<div class="wrap sgdd-settings">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message.
		if ( isset( $_GET['updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'skaut-drive-documents' ) . '</p></div>';
		}

		echo '<form action="' . esc_url( network_admin_url( 'edit.php?action=' . self::SLUG ) ) . '" method="post">';
		wp_nonce_field( self::SLUG );
		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Connection to Google Drive', 'skaut-drive-documents' ) . '</legend>';
		self::choice( Network::MODE_SITE, $mode, __( 'Each site connects to Google Drive on its own', 'skaut-drive-documents' ), __( 'The administrator of each site sets up the connection and the root folder in the settings of the site, as needed.', 'skaut-drive-documents' ) );
		self::choice( Network::MODE_SHARED, $mode, __( 'All sites share one connection', 'skaut-drive-documents' ), __( 'The connection to Google Drive and the root folder are set once, on the main site, by a super admin. The other sites use them and can’t change them. The other settings, such as the defaults of the blocks, stay separate for each site.', 'skaut-drive-documents' ) );
		echo '</fieldset>';
		submit_button();
		echo '</form>';

		if ( Network::MODE_SHARED === $mode ) {
			self::status();
		}

		echo '</div>';
	}

	/**
	 * Saves the page.
	 */
	public static function save(): never {
		check_admin_referer( self::SLUG );

		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'skaut-drive-documents' ), '', array( 'response' => 403 ) );
		}

		Network::set_mode( isset( $_POST['sgdd_network_mode'] ) ? sanitize_key( wp_unslash( $_POST['sgdd_network_mode'] ) ) : Network::MODE_SITE );
		wp_safe_redirect( network_admin_url( 'settings.php?page=' . self::SLUG . '&updated=true' ) );
		exit;
	}

	/**
	 * Renders one choice of the mode.
	 *
	 * @param string $value The mode.
	 * @param string $current The current mode.
	 * @param string $label The label.
	 * @param string $description The description.
	 */
	private static function choice( string $value, string $current, string $label, string $description ): void {
		echo '<p><label><input type="radio" name="sgdd_network_mode" value="' . esc_attr( $value ) . '"' . checked( $value, $current, false ) . '> <strong>' . esc_html( $label ) . '</strong></label><br>';
		echo '<span class="description">' . esc_html( $description ) . '</span></p>';
	}

	/**
	 * Renders the state of the shared connection, with a link to its settings.
	 */
	private static function status(): void {
		echo '<h2>' . esc_html__( 'Shared connection', 'skaut-drive-documents' ) . '</h2>';

		if ( Google_Client::is_authorized() ) {
			echo '<p><span class="sgdd-status sgdd-status--ok">' . esc_html__( 'The plugin has access to Google Drive.', 'skaut-drive-documents' ) . '</span></p>';
		} else {
			echo '<p>' . esc_html__( 'The shared connection to Google Drive isn’t set up yet.', 'skaut-drive-documents' ) . '</p>';
		}

		echo '<p><a class="button button-primary" href="' . esc_url( Network::settings_url() ) . '">' . esc_html__( 'Set up the connection and the root folder', 'skaut-drive-documents' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'The settings are on the main site, so the redirect URI for Google is the one of the main site.', 'skaut-drive-documents' ) . ' ';
		printf(
			/* translators: 1: Start of a help link 2: End of the help link */
			esc_html__( 'See the %1$sdocumentation%2$s for more information.', 'skaut-drive-documents' ),
			'<a href="' . esc_url( Plugin::help_link() ) . '" target="_blank" rel="noopener">',
			'</a>'
		);
		echo '</p>';
	}
}
