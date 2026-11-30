<?php
/**
 * Contains the Outside_Root_Exception class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Exceptions;

/**
 * The requested file or folder is not inside the root folder chosen in the plugin settings.
 */
final class Outside_Root_Exception extends Sgdd_Exception {

	/**
	 * Constructs the exception.
	 */
	public function __construct() {
		parent::__construct(
			__( 'The file or folder is not inside the root folder chosen in the plugin settings.', 'skaut-drive-documents' )
		);
		$this->http_status = 403;
	}
}
