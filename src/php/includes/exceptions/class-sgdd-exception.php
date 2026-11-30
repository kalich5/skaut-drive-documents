<?php
/**
 * Contains the Sgdd_Exception class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Exceptions;

use Exception;

/**
 * The base class for all exceptions of the plugin.
 *
 * The message of these exceptions is translated and may be shown to the user.
 */
class Sgdd_Exception extends Exception {

	/**
	 * The HTTP status used when the exception is returned from the REST API.
	 *
	 * @var int
	 */
	protected int $http_status = 500;

	/**
	 * Returns the HTTP status used when the exception is returned from the REST API.
	 */
	public function get_http_status(): int {
		return $this->http_status;
	}
}
