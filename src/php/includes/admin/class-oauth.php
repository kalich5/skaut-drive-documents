<?php
/**
 * Contains the OAuth class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Admin;

use Sgdd\Drive;
use Sgdd\Google_Client;
use Sgdd\Network;
use Sgdd\Vendor\Google\Service\Drive as Drive_Service;
use Sgdd\Vendor\Google\Service\Exception as Google_Service_Exception;
use Throwable;

/**
 * Grants and revokes the access of the plugin to Google Drive.
 */
final class OAuth {

	/**
	 * Redirects to the Google consent screen.
	 */
	public static function grant_redirect(): never {
		$client = Google_Client::unauthorized();
		// The state protects the redirect back from Google against cross-site request forgery.
		$client->setState( wp_create_nonce( 'sgdd_oauth_state' ) );
		$url = $client->createAuthUrl();
		// The URL points to Google, so wp_safe_redirect() can't be used.
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/**
	 * Handles the redirect back from the Google consent screen.
	 */
	public static function grant_return(): never {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The request comes from Google.
		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The state is the nonce.
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';

		if ( false === wp_verify_nonce( $state, 'sgdd_oauth_state' ) ) {
			add_settings_error( 'general', 'oauth_failed', __( 'The authorization has expired. Please try again.', 'skaut-drive-documents' ), 'error' );
		} elseif ( '' === $code ) {
			add_settings_error( 'general', 'oauth_failed', __( 'Google hasn\'t returned an authorization code. Please try again.', 'skaut-drive-documents' ), 'error' );
		} elseif ( ! Google_Client::is_authorized() ) {
			self::fetch_access_token( $code );
		}

		if ( array() === get_settings_errors() ) {
			add_settings_error( 'general', 'oauth_updated', __( 'Access granted.', 'skaut-drive-documents' ), 'success' );
		}

		self::redirect_back();
	}

	/**
	 * Revokes the access to Google Drive.
	 */
	public static function revoke(): never {
		try {
			Google_Client::unauthorized()->revokeToken( get_option( Google_Client::TOKEN_OPTION ) );
		} catch ( Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// The token is removed even if Google can't be reached, so that it can be granted again.
		}

		Network::delete_option( Google_Client::TOKEN_OPTION );
		Drive::clear_cache();
		add_settings_error( 'general', 'oauth_updated', __( 'Access revoked.', 'skaut-drive-documents' ), 'success' );
		self::redirect_back();
	}

	/**
	 * Exchanges the authorization code for a token and checks that the Drive API works.
	 *
	 * @param string $code The authorization code.
	 */
	private static function fetch_access_token( string $code ): void {
		$client = Google_Client::unauthorized();

		try {
			$token = $client->fetchAccessTokenWithAuthCode( $code );

			if ( isset( $token['error'] ) ) {
				add_settings_error(
					'general',
					'oauth_failed',
					esc_html__( 'Google has refused the authorization:', 'skaut-drive-documents' ) . ' ' . esc_html( strval( $token['error_description'] ?? $token['error'] ) ),
					'error'
				);

				return;
			}

			if ( ! isset( $token['refresh_token'] ) ) {
				add_settings_error( 'general', 'oauth_failed', esc_html__( 'Google hasn\'t provided a refresh token. Please try again.', 'skaut-drive-documents' ), 'error' );

				return;
			}

			( new Drive_Service( $client ) )->drives->listDrives( array( 'pageSize' => 1 ) );
			update_option( Google_Client::TOKEN_OPTION, $token, false );
			Drive::clear_cache();
		} catch ( Google_Service_Exception $e ) {
			$errors = $e->getErrors() ?? array();

			if ( isset( $errors[0]['reason'] ) && 'accessNotConfigured' === $errors[0]['reason'] ) {
				add_settings_error(
					'general',
					'oauth_failed',
					sprintf(
						/* translators: %s: Link to the Google Cloud console */
						esc_html__( 'Google Drive API is not enabled. Please enable it at %s and try again after a while.', 'skaut-drive-documents' ),
						'<a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" rel="noopener">console.cloud.google.com</a>'
					),
					'error'
				);

				return;
			}

			add_settings_error( 'general', 'oauth_failed', esc_html__( 'An unknown error has been encountered:', 'skaut-drive-documents' ) . ' ' . esc_html( strval( $errors[0]['message'] ?? $e->getMessage() ) ), 'error' );
		} catch ( Throwable $e ) {
			add_settings_error( 'general', 'oauth_failed', esc_html__( 'An unknown error has been encountered:', 'skaut-drive-documents' ) . ' ' . esc_html( $e->getMessage() ), 'error' );
		}
	}

	/**
	 * Redirects back to the basic settings page, keeping the messages.
	 */
	private static function redirect_back(): never {
		set_transient( 'settings_errors', get_settings_errors(), 30 );
		wp_safe_redirect( admin_url( 'admin.php?page=sgdd_basic&settings-updated=true' ) );
		exit;
	}
}
