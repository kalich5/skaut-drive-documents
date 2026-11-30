<?php
/**
 * Contains the Folder_Block_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Tests\Drive_Fixtures;

/**
 * Tests the rendering of the Drive folder block.
 *
 * @covers \Sgdd\Blocks\Folder_Block
 * @covers \Sgdd\Blocks\Legacy_Block
 */
final class Folder_Block_Test extends WP_UnitTestCase {

	/**
	 * Prepares the content of the root folder.
	 */
	public function set_up(): void {
		parent::set_up();
		Drive_Fixtures::authorize();
		Drive_Fixtures::folder( 'root', Drive_Fixtures::files() );
	}

	/**
	 * Tests the list of files.
	 */
	public function test_list(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/folder {"folderId":"root","path":["root"],"layout":"list"} /-->' );

		$this->assertStringContainsString( 'sgdd-folder--list', $html );
		$this->assertStringContainsString( 'Report &lt;2025&gt;.pdf', $html );
		$this->assertStringContainsString( 'data-sgdd-preview="https://drive.google.com/file/d/pdf1/preview"', $html );
		$this->assertStringContainsString( 'https://drive.google.com/drive/folders/folder1', $html );
		$this->assertSame( 3, substr_count( $html, '<li ' ) );
	}

	/**
	 * Tests the options of the block.
	 */
	public function test_options(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/folder {"folderId":"root","path":["root"],"layout":"grid","showSubfolders":false,"showDownload":false,"openMode":"drive","columns":4} /-->' );

		$this->assertStringContainsString( 'sgdd-folder--grid', $html );
		$this->assertStringContainsString( '--sgdd-columns:4', $html );
		$this->assertStringNotContainsString( 'folder1', $html );
		$this->assertStringNotContainsString( 'sgdd-item__download', $html );
		$this->assertStringNotContainsString( 'data-sgdd-preview', $html );
	}

	/**
	 * Tests that a folder outside of the root folder is not shown.
	 */
	public function test_outside_root(): void {
		Drive_Fixtures::folder( 'secret', Drive_Fixtures::files() );
		wp_set_current_user( 0 );

		$this->assertSame( '', trim( do_blocks( '<!-- wp:skaut-drive-documents/folder {"folderId":"secret","path":["secret"]} /-->' ) ) );
	}

	/**
	 * Tests a subfolder whose parent is checked.
	 */
	public function test_subfolder(): void {
		Drive_Fixtures::parents( 'folder1', array( 'my-drive-id' ) );
		set_transient( 'sgdd_' . intval( get_option( 'sgdd_cache_generation', 0 ) ) . '_my_drive_id', array( 'v' => 'my-drive-id' ), HOUR_IN_SECONDS );
		Drive_Fixtures::folder( 'folder1', array( Drive_Fixtures::files()[2] ) );

		$html = do_blocks( '<!-- wp:skaut-drive-documents/folder {"folderId":"folder1","path":["root","folder1"]} /-->' );

		$this->assertStringContainsString( 'doc1', $html );
		$this->assertStringNotContainsString( 'pdf1', $html );
	}

	/**
	 * Tests the block of version 1 of the plugin.
	 */
	public function test_legacy_block(): void {
		$html = do_blocks( '<!-- wp:skaut-google-drive-documents/block {"folderType":"grid","gridCols":2,"listWidth":"500"} /-->' );

		$this->assertStringContainsString( 'sgdd-folder--grid', $html );
		$this->assertStringContainsString( 'width:500px', $html );
		$this->assertStringContainsString( 'pdf1', $html );

		$html = do_blocks( '<!-- wp:skaut-google-drive-documents/block {"fileId":"abc","embedHeight":"300"} /-->' );
		$this->assertStringContainsString( 'https://drive.google.com/file/d/abc/preview', $html );
		$this->assertStringContainsString( 'height:300px', $html );
	}
}
