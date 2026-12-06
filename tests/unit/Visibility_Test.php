<?php
/**
 * Contains the Visibility_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Drive_File;
use Sgdd\File_Proxy;
use Sgdd\Signature;
use Sgdd\Tests\Drive_Fixtures;

/**
 * Tests the blocks only for logged-in users and the file proxy.
 *
 * @covers \Sgdd\Blocks\Access
 * @covers \Sgdd\Blocks\Links
 * @covers \Sgdd\File_Proxy
 */
final class Visibility_Test extends WP_UnitTestCase {

	/**
	 * Prepares the root folder with a PDF and a Word document.
	 */
	public function set_up(): void {
		parent::set_up();
		Drive_Fixtures::authorize();
		Drive_Fixtures::my_drive( 'my-drive-id' );
		Drive_Fixtures::folder(
			'root',
			array(
				new Drive_File( 'pdf1', 'Report.pdf', 'application/pdf', '2026-01-01T00:00:00Z', 1000, 'https://lh3.googleusercontent.com/thumb' ),
				new Drive_File( 'doc1', 'Letter.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ),
			)
		);
		Drive_Fixtures::parents( 'pdf1', array( 'my-drive-id' ) );
		Drive_Fixtures::parents( 'secret', array( 'other-folder' ) );
		Drive_Fixtures::parents( 'other-folder', array() );
		Drive_Fixtures::file( new Drive_File( 'pdf1', 'Report.pdf', 'application/pdf', '', 1000 ) );
		Drive_Fixtures::file( new Drive_File( 'secret', 'Secret.pdf', 'application/pdf', '', 1000 ) );
		Drive_Fixtures::file( new Drive_File( 'huge', 'Huge.mp4', 'video/mp4', '', 2 * File_Proxy::MAX_SIZE ) );
		Drive_Fixtures::parents( 'huge', array( 'my-drive-id' ) );
	}

	/**
	 * Tests that visitors see a link to log in instead of the block.
	 */
	public function test_login_message(): void {
		wp_set_current_user( 0 );

		foreach ( array( 'folder {"path":["root"],"visibility":"logged-in"}', 'document {"fileId":"pdf1","mimeType":"application/pdf","visibility":"logged-in"}', 'recent {"visibility":"logged-in"}', 'search {"visibility":"logged-in"}' ) as $block ) {
			$html = do_blocks( '<!-- wp:skaut-drive-documents/' . $block . ' /-->' );

			$this->assertStringContainsString( 'sgdd-login', $html, $block );
			$this->assertStringContainsString( 'wp-login.php', $html, $block );
			$this->assertStringNotContainsString( 'pdf1', $html, $block );
		}
	}

	/**
	 * Tests that logged-in users get links through the website, and no thumbnails from Google.
	 */
	public function test_proxy_links(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$html = do_blocks( '<!-- wp:skaut-drive-documents/folder {"path":["root"],"layout":"grid","visibility":"logged-in"} /-->' );

		$this->assertStringContainsString( 'sgdd_file=pdf1', $html );
		$this->assertStringContainsString( 'data-sgdd-preview="' . esc_url( File_Proxy::url( 'pdf1', true ) ) . '"', $html );
		$this->assertStringNotContainsString( 'drive.google.com/file/d/pdf1', $html );
		$this->assertStringNotContainsString( 'googleusercontent', $html );
		// A Word document can't be shown in the browser, so it has no preview, only a download.
		$this->assertStringNotContainsString( 'data-sgdd-preview="' . esc_url( File_Proxy::url( 'doc1', true ) ) . '"', $html );
		$this->assertStringContainsString( esc_url( File_Proxy::url( 'doc1', false ) ), $html );
	}

	/**
	 * Tests the document block for logged-in users.
	 */
	public function test_document(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$html = do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"pdf1","mimeType":"application/pdf","visibility":"logged-in"} /-->' );
		$this->assertStringContainsString( '<iframe src="' . esc_url( File_Proxy::url( 'pdf1', true ) ) . '"', $html );

		$html = do_blocks( '<!-- wp:skaut-drive-documents/document {"fileId":"doc1","mimeType":"application/vnd.openxmlformats-officedocument.wordprocessingml.document","visibility":"logged-in"} /-->' );
		$this->assertStringNotContainsString( '<iframe', $html );
		$this->assertStringContainsString( 'sgdd-doc--link', $html );
	}

	/**
	 * Tests which requests the file proxy accepts.
	 */
	public function test_authorize(): void {
		$valid = Signature::sign( 'file', 'pdf1' );

		wp_set_current_user( 0 );
		$this->assertNull( File_Proxy::authorize( 'pdf1', $valid ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$file = File_Proxy::authorize( 'pdf1', $valid );
		$this->assertInstanceOf( Drive_File::class, $file );
		$this->assertSame( 'Report.pdf', $file->name );

		$this->assertNull( File_Proxy::authorize( 'pdf1', 'forged' ) );
		$this->assertNull( File_Proxy::authorize( 'secret', Signature::sign( 'file', 'secret' ) ), 'Outside of the root folder.' );
		$this->assertNull( File_Proxy::authorize( 'huge', Signature::sign( 'file', 'huge' ) ), 'Too large.' );
	}

	/**
	 * Tests which files are shown in the browser.
	 */
	public function test_can_inline(): void {
		$this->assertTrue( File_Proxy::can_inline( 'pdf', 'application/pdf' ) );
		$this->assertTrue( File_Proxy::can_inline( 'gdoc', 'application/vnd.google-apps.document' ) );
		$this->assertTrue( File_Proxy::can_inline( 'image', 'image/png' ) );
		$this->assertFalse( File_Proxy::can_inline( 'image', 'image/svg+xml' ) );
		$this->assertFalse( File_Proxy::can_inline( 'text', 'text/html' ) );
		$this->assertFalse( File_Proxy::can_inline( 'word', 'application/msword' ) );
	}

	/**
	 * Tests that in a multisite network, only the users of the site can see a block for logged-in users.
	 */
	public function test_multisite_members(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs a multisite network.' );
		}

		$other_site = self::factory()->blog->create();
		$outsider   = self::factory()->user->create();
		remove_user_from_blog( $outsider, get_current_blog_id() );
		add_user_to_blog( $other_site, $outsider, 'subscriber' );
		wp_set_current_user( $outsider );

		$html = do_blocks( '<!-- wp:skaut-drive-documents/folder {"path":["root"],"visibility":"logged-in"} /-->' );

		$this->assertStringContainsString( 'sgdd-login', $html );
		$this->assertStringNotContainsString( 'wp-login.php', $html );
		$this->assertStringNotContainsString( 'pdf1', $html );
		$this->assertNull( File_Proxy::authorize( 'pdf1', Signature::sign( 'file', 'pdf1' ) ) );

		$member = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $member );

		$this->assertStringContainsString( 'sgdd_file=pdf1', do_blocks( '<!-- wp:skaut-drive-documents/folder {"path":["root"],"visibility":"logged-in"} /-->' ) );
	}

	/**
	 * Tests that a signature from one site of a multisite network doesn't work on another.
	 */
	public function test_multisite_signature(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs a multisite network.' );
		}

		$signature = Signature::sign( 'file', 'pdf1' );
		switch_to_blog( self::factory()->blog->create() );
		$valid = Signature::verify( $signature, 'file', 'pdf1' );
		restore_current_blog();

		$this->assertFalse( $valid );
	}
}
