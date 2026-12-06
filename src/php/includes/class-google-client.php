<?php
/**
 * Contains the Google_Client class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use Sgdd\Exceptions\API_Exception;
use Sgdd\Exceptions\Not_Authorized_Exception;
use Sgdd\Exceptions\Not_Found_Exception;
use Sgdd\Vendor\Google\Client;
use Sgdd\Vendor\Google\Service\Drive;
use Sgdd\Vendor\Google\Service\Exception as Google_Service_Exception;
use Throwable;

/**
 * Creates and authorizes the Google API client.
 */
final class Google_Client {

	/**
	 * The name of the option holding the OAuth access token.
	 */
	public const TOKEN_OPTION = 'sgdd_access_token';

	/**
	 * The authorized Google Drive client, created on first use.
	 *
	 * @var Drive|null
	 */
	private static ?Drive $drive = null;

	/**
	 * Returns a Google client with the app details, but without authorization.
	 */
	public static function unauthorized(): Client {
		$client = new Client();
		$client->setAuthConfig(
			array(
				'client_id'     => Options::$client_id->get(),
				'client_secret' => Options::$client_secret->get(),
				'redirect_uris' => array( Options::$redirect_uri->get() ),
			)
		);
		$client->setApplicationName( 'Skaut Drive Documents' );
		$client->setAccessType( 'offline' );
		$client->setPrompt( 'consent' );
		// The full scope is needed to make documents public from the block editor.
		$client->addScope( Drive::DRIVE );

		return $client;
	}

	/**
	 * Returns whether the plugin has been granted access to Google Drive.
	 */
	public static function is_authorized(): bool {
		return false !== get_option( self::TOKEN_OPTION, false );
	}

	/**
	 * Returns an authorized Google Drive client.
	 *
	 * @throws Not_Authorized_Exception The plugin hasn't been granted access or the access has expired.
	 */
	public static function drive(): Drive {
		if ( null !== self::$drive ) {
			return self::$drive;
		}

		$token = get_option( self::TOKEN_OPTION, false );

		if ( ! is_array( $token ) ) {
			throw new Not_Authorized_Exception();
		}

		$client = self::unauthorized();
		$client->setAccessToken( $token );

		if ( $client->isAccessTokenExpired() ) {
			$response = $client->fetchAccessTokenWithRefreshToken( $client->getRefreshToken() );

			if ( isset( $response['error'] ) ) {
				if ( in_array( $response['error'], array( 'invalid_grant', 'invalid_client', 'unauthorized_client' ), true ) ) {
					// The access can't be renewed. Removing it shows the plugin as not authorized, so it can be granted again.
					Network::delete_option( self::TOKEN_OPTION );
				}

				throw new Not_Authorized_Exception();
			}

			update_option( self::TOKEN_OPTION, array_merge( $token, $client->getAccessToken() ), false );
		}

		self::$drive = new Drive( $client );

		return self::$drive;
	}

	/**
	 * Runs a Google Drive API call and converts its errors to exceptions of the plugin.
	 *
	 * @template T
	 *
	 * @param callable(Drive): T $call The API call.
	 *
	 * @return T The result of the call.
	 *
	 * @throws Not_Authorized_Exception The plugin hasn't been granted access or the access has expired.
	 * @throws Not_Found_Exception The file wasn't found.
	 * @throws API_Exception Any other API error.
	 */
	public static function call( callable $call ): mixed {
		$drive = self::drive();

		try {
			return $call( $drive );
		} catch ( Google_Service_Exception $e ) {
			$errors  = $e->getErrors() ?? array();
			$reasons = array_column( $errors, 'reason' );

			if ( 404 === $e->getCode() || in_array( 'notFound', $reasons, true ) ) {
				throw new Not_Found_Exception();
			}

			if ( 401 === $e->getCode() ) {
				throw new Not_Authorized_Exception();
			}

			$rate_limit = array() !== array_intersect( array( 'rateLimitExceeded', 'userRateLimitExceeded' ), $reasons );
			$message    = isset( $errors[0]['message'] ) && is_string( $errors[0]['message'] ) ? $errors[0]['message'] : $e->getMessage();

			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The message is escaped when it is shown.
			throw new API_Exception( $message, $rate_limit, $e );
		} catch ( Not_Authorized_Exception | Not_Found_Exception | API_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Rethrown unchanged.
			throw $e;
		} catch ( Throwable $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The message is escaped when it is shown.
			throw new API_Exception( $e->getMessage(), false, $e );
		}
	}
}
