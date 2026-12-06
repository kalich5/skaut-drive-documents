<?php
/**
 * Contains the Recent_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Admin\Dashboard;
use Sgdd\Drive_File;
use Sgdd\Tests\Drive_Fixtures;

/**
 * Tests the recently changed documents: the block and the dashboard.
 *
 * @covers \Sgdd\Blocks\Recent_Block
 * @covers \Sgdd\Admin\Dashboard
 */
final class Recent_Test extends WP_UnitTestCase {

	/**
	 * Prepares the recently changed files of the root folder.
	 */
	public function set_up(): void {
		parent::set_up();
		Drive_Fixtures::authorize();
		$files = array(
			new Drive_File( 'doc1', 'Programme', 'application/vnd.google-apps.document', gmdate( 'c', time() - HOUR_IN_SECONDS ) ),
			new Drive_File( 'pdf1', 'Report <1>.pdf', 'application/pdf', gmdate( 'c', time() - 3 * DAY_IN_SECONDS ), 2048 ),
		);
		Drive_Fixtures::recent( 'root', 30, 10, $files );
		Drive_Fixtures::recent( 'root', 30, 8, $files );
		Drive_Fixtures::recent( 'root', 7, 50, array() );
	}

	/**
	 * Tests the block.
	 */
	public function test_block(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/recent {"title":"News"} /-->' );

		$this->assertStringContainsString( '<h3 class="sgdd-folder__title">News</h3>', $html );
		$this->assertStringContainsString( 'Programme', $html );
		$this->assertStringContainsString( 'Report &lt;1&gt;.pdf', $html );
		$this->assertLessThan( strpos( $html, 'Report' ), strpos( $html, 'Programme' ) );
	}

	/**
	 * Tests the dashboard widget.
	 */
	public function test_widget(): void {
		$html = Dashboard::list( 30, 8, true );

		$this->assertStringContainsString( 'href="https://docs.google.com/document/d/doc1/view"', $html );
		$this->assertStringContainsString( 'Report &lt;1&gt;.pdf', $html );
		$this->assertStringContainsString( human_time_diff( time() - HOUR_IN_SECONDS ), $html );
	}

	/**
	 * Tests the page with the full list, and an empty period.
	 */
	public function test_page(): void {
		$this->assertStringContainsString( '<table class="widefat striped', Dashboard::list( 30, 10, false ) );
		$this->assertStringContainsString( '7', Dashboard::list( 7, 50, false ) );
		$this->assertStringNotContainsString( '<table', Dashboard::list( 7, 50, false ) );
	}
}
