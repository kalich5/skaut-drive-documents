<?php
/**
 * Contains the Content_Block_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Tests\Drive_Fixtures;

/**
 * Tests the rendering of the Drive document content block.
 *
 * @covers \Sgdd\Blocks\Content_Block
 */
final class Content_Block_Test extends WP_UnitTestCase {

	/**
	 * Prepares the content of the files.
	 */
	public function set_up(): void {
		parent::set_up();
		Drive_Fixtures::authorize();
		Drive_Fixtures::parents( 'sheet1', array( 'my-drive-id' ) );
		Drive_Fixtures::parents( 'doc1', array( 'my-drive-id' ) );
		Drive_Fixtures::my_drive( 'my-drive-id' );
		Drive_Fixtures::content(
			'sheet1',
			'gsheet',
			array(
				array(
					'name' => 'Vstupenky',
					'html' => '<table><tbody><tr><td>Typ</td><td>Cena</td></tr><tr><td>Plná</td><td style="text-align:right;background-color:#fce8b2;color:#000000">350 Kč</td></tr></tbody></table>',
				),
				array(
					'name' => 'Stoly',
					'html' => '<table><tbody><tr><td>Stůl 1</td></tr></tbody></table>',
				),
			)
		);
		Drive_Fixtures::content(
			'doc1',
			'gdoc',
			array(
				array(
					'name' => '',
					'html' => '<h2>Program</h2><p>Text</p>',
				),
			)
		);
	}

	/**
	 * Tests a spreadsheet with all its sheets and a header row.
	 */
	public function test_spreadsheet(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/content {"fileId":"sheet1","mimeType":"application/vnd.google-apps.spreadsheet","path":["root","sheet1"]} /-->' );

		$this->assertStringContainsString( '<thead><tr><th>Typ</th><th>Cena</th></tr></thead><tbody><tr><td>Plná</td>', $html );
		$this->assertStringContainsString( 'sgdd-content__sheet-name">Vstupenky<', $html );
		$this->assertStringContainsString( 'Stůl 1', $html );
		$this->assertStringNotContainsString( '<iframe', $html );
	}

	/**
	 * Tests one chosen sheet without a header row and with a maximum height.
	 */
	public function test_one_sheet(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/content {"fileId":"sheet1","mimeType":"application/vnd.google-apps.spreadsheet","path":["root","sheet1"],"sheet":"Vstupenky","headerRow":false,"maxHeight":"400"} /-->' );

		$this->assertStringNotContainsString( 'Stůl 1', $html );
		$this->assertStringNotContainsString( '<thead>', $html );
		$this->assertStringNotContainsString( 'sgdd-content__sheet-name', $html );
		$this->assertStringContainsString( 'max-height:400px', $html );
	}

	/**
	 * Tests the colours of the cells.
	 */
	public function test_colors(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/content {"fileId":"sheet1","mimeType":"application/vnd.google-apps.spreadsheet","path":["root","sheet1"],"sheet":"Vstupenky"} /-->' );
		$this->assertStringContainsString( 'background-color:#fce8b2', $html );
		$this->assertStringContainsString( 'sgdd-content__table--colors', $html );

		$html = do_blocks( '<!-- wp:skaut-drive-documents/content {"fileId":"sheet1","mimeType":"application/vnd.google-apps.spreadsheet","path":["root","sheet1"],"sheet":"Vstupenky","keepColors":false} /-->' );
		$this->assertStringNotContainsString( 'background-color', $html );
		$this->assertStringContainsString( '<td style="text-align:right">350 Kč</td>', $html );
	}

	/**
	 * Tests a document with its title and a link to Google Drive.
	 */
	public function test_document(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/content {"fileId":"doc1","fileName":"Ples","mimeType":"application/vnd.google-apps.document","path":["root","doc1"],"showTitle":true,"showSource":true} /-->' );

		$this->assertStringContainsString( '<div class="sgdd-content__document"><h2>Program</h2><p>Text</p></div>', $html );
		$this->assertStringContainsString( 'sgdd-content__title">Ples<', $html );
		$this->assertStringContainsString( 'https://docs.google.com/document/d/doc1/view', $html );
	}

	/**
	 * Tests that a file outside of the root folder is not shown.
	 */
	public function test_outside_root(): void {
		wp_set_current_user( 0 );

		$this->assertSame( '', trim( do_blocks( '<!-- wp:skaut-drive-documents/content {"fileId":"sheet1","mimeType":"application/vnd.google-apps.spreadsheet","path":["other","sheet1"]} /-->' ) ) );
	}

	/**
	 * Tests that other files are shown as an embedded preview.
	 */
	public function test_other_file(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/content {"fileId":"pdf1","mimeType":"application/pdf"} /-->' );

		$this->assertStringContainsString( '<iframe src="https://drive.google.com/file/d/pdf1/preview"', $html );
	}
}
