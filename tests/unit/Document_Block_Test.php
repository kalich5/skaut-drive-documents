<?php
/**
 * Contains the Document_Block_Test class.
 *
 * @package skaut-drive-documents
 */

/**
 * Tests the rendering of the Drive document block.
 *
 * @covers \Sgdd\Blocks\Document_Block
 */
final class Document_Block_Test extends WP_UnitTestCase {

	/**
	 * Tests an embedded PDF with escaping of the name.
	 */
	public function test_preview(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"abc","fileName":"A <b>report</b>","mimeType":"application/pdf"} /-->' );

		$this->assertStringContainsString( 'src="https://drive.google.com/file/d/abc/preview"', $html );
		$this->assertStringContainsString( 'A &lt;b&gt;report&lt;/b&gt;', $html );
		$this->assertStringNotContainsString( '<b>report', $html );
		$this->assertStringContainsString( 'sgdd-kind-pdf', $html );
	}

	/**
	 * Tests the embedded editor of a Google document.
	 */
	public function test_edit_mode(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"abc","mimeType":"application/vnd.google-apps.document","mode":"edit"} /-->' );

		$this->assertStringContainsString( 'src="https://docs.google.com/document/d/abc/edit"', $html );
		$this->assertStringContainsString( 'sgdd-doc__note', $html );
	}

	/**
	 * Tests that a PDF can't be shown in the embedded editor.
	 */
	public function test_edit_mode_falls_back_to_preview(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"abc","mimeType":"application/pdf","mode":"edit"} /-->' );

		$this->assertStringContainsString( '/preview"', $html );
		$this->assertStringContainsString( 'sgdd-doc--preview', $html );
	}

	/**
	 * Tests the link-only mode.
	 */
	public function test_link_mode(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"abc","mimeType":"application/pdf","mode":"link"} /-->' );

		$this->assertStringNotContainsString( '<iframe', $html );
		$this->assertStringContainsString( 'sgdd-doc__header', $html );
	}

	/**
	 * Tests the height of the embedded document.
	 */
	public function test_height(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"abc","height":"500"} /-->' );
		$this->assertStringContainsString( 'height:500px', $html );

		$html = do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"abc","height":"1px;background:red"} /-->' );
		$this->assertStringNotContainsString( 'background:red', $html );
	}

	/**
	 * Tests that an invalid file ID renders nothing.
	 */
	public function test_invalid_id(): void {
		$this->assertSame( '', trim( do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"a\"b"} /-->' ) ) );
		$this->assertSame( '', trim( do_blocks( '<!-- wp:skaut-drive-documents/document /-->' ) ) );
	}
}
