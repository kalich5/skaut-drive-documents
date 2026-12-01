<?php
/**
 * Contains the Legacy_Block_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Drive_File;
use Sgdd\Tests\Drive_Fixtures;

/**
 * Tests the block of version 1 of the plugin.
 *
 * @covers \Sgdd\Blocks\Legacy_Block
 */
final class Legacy_Block_Test extends WP_UnitTestCase {

	/**
	 * Prepares a root folder `web` in My Drive, with a subfolder `sub`.
	 */
	public function set_up(): void {
		parent::set_up();
		Drive_Fixtures::authorize();
		update_option( 'sgdd_root_path', array( 'root', 'web' ) );
		Drive_Fixtures::parents( 'sub', array( 'web' ) );
		Drive_Fixtures::folder( 'web', array( new Drive_File( 'sub', 'Sub', Drive_File::FOLDER ) ) );
		Drive_Fixtures::folder( 'sub', array( new Drive_File( 'pdf1', 'Report.pdf', 'application/pdf' ) ) );
	}

	/**
	 * Tests a path below the root folder, as saved by version 1.
	 */
	public function test_path_below_root(): void {
		$html = do_blocks( '<!-- wp:skaut-google-drive-documents/block {"idsPath":["sub"],"folderId":"sub"} /-->' );

		$this->assertStringContainsString( 'Report.pdf', $html );
	}

	/**
	 * Tests a path which starts with the root folder, saved when the root folder of version 1 was higher up.
	 */
	public function test_path_starting_with_root(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$html = do_blocks( '<!-- wp:skaut-google-drive-documents/block {"idsPath":["web","sub"],"folderId":"sub"} /-->' );

		$this->assertStringContainsString( 'Report.pdf', $html );
		$this->assertStringNotContainsString( 'sgdd-error', $html );
	}

	/**
	 * Tests the root folder itself.
	 */
	public function test_root(): void {
		$this->assertStringContainsString( 'Sub', do_blocks( '<!-- wp:skaut-google-drive-documents/block {"idsPath":["web"],"folderId":"web"} /-->' ) );
		$this->assertStringContainsString( 'Sub', do_blocks( '<!-- wp:skaut-google-drive-documents/block /-->' ) );
	}
}
