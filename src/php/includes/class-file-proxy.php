<?php
/**
 * Contains the File_Proxy class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use Sgdd\Blocks\Access;
use Sgdd\Exceptions\Sgdd_Exception;
use Sgdd\Vendor\Google\Service\Drive as Drive_Service;
use Sgdd\Vendor\Psr\Http\Message\ResponseInterface;

/**
 * Sends files from Google Drive through the website, for blocks only for logged-in users.
 *
 * Such files don't need to be shared in Google Drive: the plugin reads them with its own access. The links carry a signature of the file ID, created when a block rendered the file, and work only for logged-in users. The file must still be inside the root folder.
 */
final class File_Proxy {

	/**
	 * The largest file sent through the website. The file is read into memory first, so big videos are better opened in Google Drive.
	 */
	public const MAX_SIZE = 100 * MB_IN_BYTES;

	/**
	 * The kinds of files shown in the browser instead of downloaded, and the MIME type they are sent as.
	 *
	 * Only types the browser can't run scripts in. Google formats are exported as PDF.
	 *
	 * @var array<string, string>
	 */
	private const INLINE = array(
		'pdf'      => 'application/pdf',
		'gdoc'     => 'application/pdf',
		'gsheet'   => 'application/pdf',
		'gslides'  => 'application/pdf',
		'gdrawing' => 'application/pdf',
	);

	/**
	 * The image types shown in the browser.
	 *
	 * @var list<string>
	 */
	private const INLINE_IMAGES = array( 'image/png', 'image/jpeg', 'image/gif', 'image/webp' );

	/**
	 * Registers the handler of the proxy URLs.
	 */
	public static function init(): void {
		add_action( 'template_redirect', array( self::class, 'handle' ), 1 );
	}

	/**
	 * Returns the URL of a file sent through the website.
	 *
	 * @param string $file_id The ID of the file.
	 * @param bool   $inline Whether to show the file in the browser rather than download it.
	 */
	public static function url( string $file_id, bool $inline ): string {
		$args = array(
			'sgdd_file' => $file_id,
			'sgdd_sig'  => Signature::sign( 'file', $file_id ),
		);

		if ( $inline ) {
			$args['sgdd_inline'] = '1';
		}

		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * Returns whether a file can be shown in the browser through the website.
	 *
	 * @param string $kind The kind of the file.
	 * @param string $mime_type The MIME type of the file.
	 */
	public static function can_inline( string $kind, string $mime_type ): bool {
		return isset( self::INLINE[ $kind ] ) || in_array( $mime_type, self::INLINE_IMAGES, true );
	}

	/**
	 * Checks a request for a file: a valid signature, a logged-in user and a file inside the root folder.
	 *
	 * @param string $file_id The ID of the file.
	 * @param string $signature The signature from the URL.
	 *
	 * @return Drive_File|null The file, or null if it can't be sent.
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function authorize( string $file_id, string $signature ): ?Drive_File {
		if ( ! Signature::verify( $signature, 'file', $file_id ) || ! Access::allowed( Access::LOGGED_IN ) ) {
			return null;
		}

		if ( ! Drive_Search::is_inside( $file_id, Options::$root_path->get_root_id() ) ) {
			return null;
		}

		$file = Drive::get_file( $file_id );

		return $file->is_folder() || ( null !== $file->size && $file->size > self::MAX_SIZE ) ? null : $file;
	}

	/**
	 * Sends the file requested by the current URL, if it is a proxy URL.
	 */
	public static function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The URL is checked by its signature.
		if ( ! isset( $_GET['sgdd_file'], $_GET['sgdd_sig'] ) ) {
			return;
		}

		$file_id   = sanitize_text_field( wp_unslash( $_GET['sgdd_file'] ) );
		$signature = sanitize_text_field( wp_unslash( $_GET['sgdd_sig'] ) );
		$inline    = isset( $_GET['sgdd_inline'] );
		// phpcs:enable

		try {
			$file = self::authorize( $file_id, $signature );
		} catch ( Sgdd_Exception $e ) {
			wp_die( esc_html( $e->getMessage() ), '', array( 'response' => absint( $e->get_http_status() ) ) );
		}

		if ( null === $file ) {
			if ( ! is_user_logged_in() ) {
				auth_redirect();
			}

			wp_die( esc_html__( 'The file is not available.', 'skaut-drive-documents' ), '', array( 'response' => 403 ) );
		}

		self::send( $file, $inline && self::can_inline( $file->kind(), $file->mime_type ) );
	}

	/**
	 * Downloads a file from Google Drive, or ends the request with an error.
	 *
	 * @param Drive_File $file The file.
	 * @param bool       $export Whether to export a Google format as PDF.
	 */
	private static function fetch( Drive_File $file, bool $export ): ResponseInterface {
		try {
			$response = Google_Client::call(
				static fn ( Drive_Service $drive ) => $export
					? $drive->files->export( $file->id, 'application/pdf', array( 'alt' => 'media' ) )
					: $drive->files->get(
						$file->id,
						array(
							'alt'               => 'media',
							'supportsAllDrives' => true,
						)
					)
			);
		} catch ( Sgdd_Exception $e ) {
			wp_die( esc_html( $e->getMessage() ), '', array( 'response' => absint( $e->get_http_status() ) ) );
		}

		if ( ! $response instanceof ResponseInterface ) {
			wp_die( esc_html__( 'The file is not available.', 'skaut-drive-documents' ), '', array( 'response' => 502 ) );
		}

		return $response;
	}

	/**
	 * Sends a file to the browser.
	 *
	 * @param Drive_File $file The file.
	 * @param bool       $inline Whether to show the file in the browser.
	 */
	private static function send( Drive_File $file, bool $inline ): never {
		$export = isset( self::INLINE[ $file->kind() ] ) && str_starts_with( $file->mime_type, 'application/vnd.google-apps.' );

		$response = self::fetch( $file, $export );

		$name = $export ? $file->name . '.pdf' : $file->name;
		$type = $export ? 'application/pdf' : $file->mime_type;

		nocache_headers();
		header( 'Content-Type: ' . ( $inline ? $type : 'application/octet-stream' ) );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . "; filename*=UTF-8''" . rawurlencode( $name ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Security-Policy: sandbox' );
		header( 'Cache-Control: private, no-store' );

		$body = $response->getBody();

		while ( ! $body->eof() ) {
			echo $body->read( 65536 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The file content.
		}

		exit;
	}
}
