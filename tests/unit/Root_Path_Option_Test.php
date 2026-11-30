<?php
/**
 * Contains the Root_Path_Option_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Options;
use Sgdd\Options\Root_Path_Option;

/**
 * Tests the root path option.
 *
 * @covers \Sgdd\Options\Root_Path_Option
 */
final class Root_Path_Option_Test extends WP_UnitTestCase {

	/**
	 * Tests the sanitization of paths.
	 */
	public function test_sanitize_path(): void {
		$this->assertSame( array( 'root', 'a_B-1' ), Root_Path_Option::sanitize_path( array( 'root', 'a_B-1' ) ) );
		$this->assertSame( array( 'root' ), Root_Path_Option::sanitize_path( array( 'root', "x' or '1'='1", 5 ) ) );
		$this->assertSame( array(), Root_Path_Option::sanitize_path( 'root' ) );
	}

	/**
	 * Tests the value submitted from the settings page.
	 */
	public function test_sanitize_submitted_value(): void {
		$this->assertSame( array( 'drive', 'folder' ), Options::$root_path->sanitize( '["drive","folder"]' ) );
		$this->assertSame( array( 'root' ), Options::$root_path->sanitize( 'not json' ) );
	}

	/**
	 * Tests the root folder ID.
	 */
	public function test_root_id(): void {
		update_option( 'sgdd_root_path', array( 'drive', 'folder' ) );
		$this->assertSame( 'folder', Options::$root_path->get_root_id() );

		delete_option( 'sgdd_root_path' );
		$this->assertSame( 'root', Options::$root_path->get_root_id() );
	}
}
