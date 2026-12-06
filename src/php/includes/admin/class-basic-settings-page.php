<?php
/**
 * Contains the Basic_Settings_Page class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Admin;

use Sgdd\Google_Client;
use Sgdd\Network;
use Sgdd\Options;
use Sgdd\Plugin;

/**
 * The basic settings page: access to Google Drive and the root folder.
 */
final class Basic_Settings_Page {

	public const SLUG = 'sgdd_basic';

	/**
	 * Registers the sections and fields of the page.
	 */
	public static function register(): void {
		add_settings_section(
			'sgdd_auth',
			__( 'Step 1: Access to Google Drive', 'skaut-drive-documents' ),
			array( self::class, 'auth_html' ),
			self::SLUG
		);
		Options::$authorized_domain->add_field();
		Options::$authorized_origin->add_field();
		Options::$redirect_uri->add_field();
		Options::$client_id->add_field( Google_Client::is_authorized() );
		Options::$client_secret->add_field( Google_Client::is_authorized() );

		if ( ! Google_Client::is_authorized() ) {
			return;
		}

		add_settings_section(
			'sgdd_root_selection',
			__( 'Step 2: Root folder', 'skaut-drive-documents' ),
			array( self::class, 'root_selection_html' ),
			self::SLUG
		);
		Options::$root_path->register();
	}

	/**
	 * Renders the page.
	 */
	public static function html(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap sgdd-settings">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		settings_errors();

		if ( ! Network::can_edit_connection() ) {
			self::managed_by_network_html();
			echo '</div>';

			return;
		}

		if ( Network::is_shared() ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'These settings are shared by all sites of the network.', 'skaut-drive-documents' ) . '</p></div>';
		}

		echo '<p>';
		printf(
			/* translators: 1: Start of a help link 2: End of the help link */
			esc_html__( 'See the %1$sdocumentation%2$s for more information about how to configure the plugin.', 'skaut-drive-documents' ),
			'<a href="' . esc_url( Plugin::help_link() ) . '" target="_blank" rel="noopener">',
			'</a>'
		);
		echo '</p>';
		echo '<form action="options.php" method="post">';
		settings_fields( self::SLUG );
		do_settings_sections( self::SLUG );
		submit_button();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Renders the header of the access section: the state of the access or the steps to grant it.
	 */
	public static function auth_html(): void {
		if ( Google_Client::is_authorized() ) {
			echo '<p><span class="sgdd-status sgdd-status--ok">' . esc_html__( 'The plugin has access to Google Drive.', 'skaut-drive-documents' ) . '</span></p>';
			echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=sgdd_basic&action=oauth_revoke' ), 'oauth_revoke' ) ) . '">' . esc_html__( 'Revoke access', 'skaut-drive-documents' ) . '</a></p>';

			return;
		}

		if ( ! self::is_redirect_uri_accepted() ) {
			echo '<div class="notice notice-warning inline"><p>' .
				esc_html__( 'This website doesn’t use HTTPS. Google only accepts HTTPS redirect URIs (except for localhost), so granting access will fail. Switch the website to HTTPS first.', 'skaut-drive-documents' ) .
				'</p></div>';
		}

		echo '<ol class="sgdd-steps">';
		echo '<li>' . esc_html__( 'Create a project in the Google Cloud console and enable the Google Drive API in it.', 'skaut-drive-documents' ) . '</li>';
		echo '<li>' . esc_html__( 'Create an OAuth client ID of the type “Web application” with the values below.', 'skaut-drive-documents' ) . '</li>';
		echo '<li>' . esc_html__( 'Fill in the client ID and secret, save the changes and grant access.', 'skaut-drive-documents' ) . '</li>';
		echo '</ol>';

		if ( '' !== Options::$client_id->get() && '' !== Options::$client_secret->get() ) {
			echo '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=sgdd_basic&action=oauth_grant' ), 'oauth_grant' ) ) . '">' . esc_html__( 'Grant access', 'skaut-drive-documents' ) . '</a></p>';
		}
	}

	/**
	 * Renders the root folder selection.
	 */
	public static function root_selection_html(): void {
		echo '<p>' . esc_html__( 'Choose the folder with the documents for this website. Only the documents in this folder and its subfolders can be shown on the website.', 'skaut-drive-documents' ) . '</p>';
		Options::$root_path->html();
		echo '<div id="sgdd-root-selection" class="sgdd-root-selection" aria-live="polite"></div>';
	}

	/**
	 * Checks whether Google accepts the redirect URI of the plugin, which needs HTTPS, except for localhost.
	 */
	private static function is_redirect_uri_accepted(): bool {
		$url = wp_parse_url( admin_url() );

		if ( ! is_array( $url ) || ! isset( $url['scheme'], $url['host'] ) || 'https' === $url['scheme'] ) {
			return true;
		}

		return in_array( $url['host'], array( 'localhost', '127.0.0.1', '[::1]' ), true );
	}

	/**
	 * Renders the state of the connection set for the whole network, on a site which can't change it.
	 */
	private static function managed_by_network_html(): void {
		echo '<p>' . esc_html__( 'The connection to Google Drive and the root folder are set for the whole network by its administrator.', 'skaut-drive-documents' ) . '</p>';

		if ( Google_Client::is_authorized() ) {
			echo '<p><span class="sgdd-status sgdd-status--ok">' . esc_html__( 'The plugin has access to Google Drive.', 'skaut-drive-documents' ) . '</span></p>';
		} else {
			echo '<p>' . esc_html__( 'The shared connection to Google Drive isn’t set up yet.', 'skaut-drive-documents' ) . '</p>';
		}

		if ( current_user_can( 'manage_network_options' ) ) {
			echo '<p><a class="button" href="' . esc_url( Network::settings_url() ) . '">' . esc_html__( 'Set up the connection and the root folder', 'skaut-drive-documents' ) . '</a></p>';
		}
	}
}
