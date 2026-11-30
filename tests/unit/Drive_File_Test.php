<?php
/**
 * Contains the Drive_File_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Drive_File;

/**
 * Tests the URLs and kinds of Google Drive files.
 *
 * @covers \Sgdd\Drive_File
 */
final class Drive_File_Test extends WP_UnitTestCase {

	/**
	 * Tests the detection of the kind of a file.
	 */
	public function test_kind_of(): void {
		$this->assertSame( 'pdf', Drive_File::kind_of( 'application/pdf' ) );
		$this->assertSame( 'gdoc', Drive_File::kind_of( 'application/vnd.google-apps.document' ) );
		$this->assertSame( 'word', Drive_File::kind_of( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ) );
		$this->assertSame( 'excel', Drive_File::kind_of( 'application/vnd.ms-excel' ) );
		$this->assertSame( 'image', Drive_File::kind_of( 'image/jpeg' ) );
		$this->assertSame( 'folder', Drive_File::kind_of( Drive_File::FOLDER ) );
		$this->assertSame( 'file', Drive_File::kind_of( 'application/x-unknown' ) );
	}

	/**
	 * Tests the preview URLs.
	 */
	public function test_preview_url(): void {
		$this->assertSame( 'https://drive.google.com/file/d/abc/preview', Drive_File::preview_url_for( 'abc', 'pdf' ) );
		$this->assertSame( 'https://docs.google.com/document/d/abc/preview', Drive_File::preview_url_for( 'abc', 'gdoc' ) );
		$this->assertStringStartsWith( 'https://docs.google.com/presentation/d/abc/embed', Drive_File::preview_url_for( 'abc', 'gslides' ) );
	}

	/**
	 * Tests the editor URLs, including Microsoft Office files.
	 */
	public function test_edit_url(): void {
		$this->assertSame( 'https://docs.google.com/spreadsheets/d/abc/edit', Drive_File::edit_url_for( 'abc', 'gsheet' ) );
		$this->assertSame( 'https://docs.google.com/document/d/abc/edit?rtpof=true', Drive_File::edit_url_for( 'abc', 'word' ) );
		$this->assertNull( Drive_File::edit_url_for( 'abc', 'pdf' ) );
	}

	/**
	 * Tests the download URLs.
	 */
	public function test_download_url(): void {
		$this->assertSame( 'https://drive.google.com/uc?export=download&id=abc', Drive_File::download_url_for( 'abc', 'pdf' ) );
		$this->assertSame( 'https://docs.google.com/document/d/abc/export?format=pdf', Drive_File::download_url_for( 'abc', 'gdoc' ) );
		$this->assertNull( Drive_File::download_url_for( 'abc', 'folder' ) );
	}

	/**
	 * Tests that a file survives the conversion to an array, as used by the cache.
	 */
	public function test_array_round_trip(): void {
		$file = new Drive_File( 'abc', 'Name', 'application/pdf', '2026-01-01T00:00:00Z', 1234, 'https://example.com/t.png' );
		$this->assertEquals( $file, Drive_File::from_array( $file->to_array() ) );
	}
}
