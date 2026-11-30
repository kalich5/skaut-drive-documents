<?php
/**
 * Contains the API_Exception class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Exceptions;

use Throwable;

/**
 * Google Drive API returned an error.
 */
final class API_Exception extends Sgdd_Exception {

	/**
	 * Constructs the exception.
	 *
	 * @param string         $message The message from Google.
	 * @param bool           $rate_limit Whether the error was caused by exceeding the rate limit.
	 * @param Throwable|null $previous The original exception.
	 */
	public function __construct( string $message, bool $rate_limit = false, ?Throwable $previous = null ) {
		parent::__construct(
			$rate_limit
				? __( 'The maximum number of requests to Google Drive has been exceeded. Please try again in a minute.', 'skaut-drive-documents' )
				/* translators: %s: The error message from Google */
				: sprintf( __( 'Google Drive returned an error: %s', 'skaut-drive-documents' ), $message ),
			0,
			$previous
		);
		$this->http_status = $rate_limit ? 429 : 502;
	}
}
