<?php
/**
 * Contains the Not_Found_Exception class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Exceptions;

/**
 * The requested file or folder doesn't exist or the plugin can't access it.
 */
final class Not_Found_Exception extends Sgdd_Exception {

	/**
	 * Constructs the exception.
	 */
	public function __construct() {
		parent::__construct(
			__( 'The file or folder wasn\'t found in Google Drive. It may have been deleted or moved.', 'skaut-drive-documents' )
		);
		$this->http_status = 404;
	}
}
