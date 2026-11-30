<?php
/**
 * Contains the Not_Authorized_Exception class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Exceptions;

/**
 * The plugin hasn't been granted access to Google Drive, or the access has expired.
 */
final class Not_Authorized_Exception extends Sgdd_Exception {

	/**
	 * Constructs the exception.
	 */
	public function __construct() {
		parent::__construct(
			__( 'Skaut Drive Documents hasn\'t been granted access to Google Drive yet, or the access has expired. Please configure the plugin.', 'skaut-drive-documents' )
		);
		$this->http_status = 503;
	}
}
