<?php
/**
 * Contains the Navigation_And_Search_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Drive_File;
use Sgdd\Drive_Search;
use Sgdd\Signature;
use Sgdd\Tests\Drive_Fixtures;

/**
 * Tests the folder navigation and the search on the website.
 *
 * @covers \Sgdd\Rest\Public_Rest_Controller
 * @covers \Sgdd\Blocks\Folder_Block
 * @covers \Sgdd\Blocks\Search_Block
 * @covers \Sgdd\Blocks\File_List
 * @covers \Sgdd\Drive_Search
 */
final class Navigation_And_Search_Test extends WP_UnitTestCase {

	/**
	 * Prepares the root folder with a subfolder `sub`, and a folder `other` elsewhere.
	 */
	public function set_up(): void {
		parent::set_up();
		Drive_Fixtures::authorize();
		Drive_Fixtures::my_drive( 'my-drive-id' );
		Drive_Fixtures::folder( 'root', array( new Drive_File( 'sub', 'Minutes', Drive_File::FOLDER ) ) );
		Drive_Fixtures::folder( 'sub', array( new Drive_File( 'pdf1', 'Minutes 2026.pdf', 'application/pdf' ) ) );
		Drive_Fixtures::parents( 'sub', array( 'my-drive-id' ) );
		Drive_Fixtures::parents( 'pdf1', array( 'sub' ) );
		Drive_Fixtures::parents( 'other', array( 'elsewhere' ) );
		Drive_Fixtures::parents( 'elsewhere', array() );
		Drive_Fixtures::file( new Drive_File( 'sub', 'Minutes', Drive_File::FOLDER ) );
	}

	/**
	 * Tests the data the folder block renders for the navigation.
	 */
	public function test_folder_block_data(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/folder {"path":["root"],"folderName":"Documents"} /-->' );

		$this->assertStringContainsString( 'data-sgdd-folder="sub"', $html );
		$this->assertStringContainsString( 'data-sgdd-signature="' . Signature::sign_path( array( 'root' ), 'public' ) . '"', $html );
		$this->assertStringContainsString( 'sgdd-folder__path', $html );

		$html = do_blocks( '<!-- wp:skaut-drive-documents/folder {"path":["root"],"navigateSubfolders":false} /-->' );
		$this->assertStringNotContainsString( 'data-sgdd-folder', $html );
		$this->assertStringNotContainsString( 'data-sgdd-signature', $html );
	}

	/**
	 * Tests opening a subfolder.
	 */
	public function test_open_subfolder(): void {
		$response = $this->folder( array( 'root' ), Signature::sign_path( array( 'root' ), 'public' ), array( 'sub' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			array(
				array(
					'id'   => 'sub',
					'name' => 'Minutes',
				),
			),
			$response->get_data()['path']
		);
		$this->assertStringContainsString( 'Minutes 2026.pdf', $response->get_data()['html'] );
	}

	/**
	 * Tests that the navigation can't leave the folder of the block.
	 */
	public function test_navigation_stays_in_the_block(): void {
		$signature = Signature::sign_path( array( 'root' ), 'public' );

		$this->assertSame( 403, $this->folder( array( 'root' ), 'forged', array( 'sub' ) )->get_status() );
		$this->assertSame( 403, $this->folder( array( 'other' ), $signature, array() )->get_status() );
		$this->assertSame( 403, $this->folder( array( 'root' ), $signature, array( 'other' ) )->get_status() );
	}

	/**
	 * Tests that a block for logged-in users can't be browsed by visitors.
	 */
	public function test_navigation_for_logged_in_users(): void {
		$signature = Signature::sign_path( array( 'root' ), 'logged-in' );
		wp_set_current_user( 0 );

		$this->assertSame( 403, $this->folder( array( 'root' ), $signature, array( 'sub' ), '{"visibility":"logged-in"}' )->get_status() );
		// The visibility is part of the signature, so it can't be changed to public.
		$this->assertSame( 403, $this->folder( array( 'root' ), $signature, array( 'sub' ), '{"visibility":"public"}' )->get_status() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( 200, $this->folder( array( 'root' ), $signature, array( 'sub' ), '{"visibility":"logged-in"}' )->get_status() );
	}

	/**
	 * Tests the search.
	 */
	public function test_search(): void {
		Drive_Fixtures::search( 'root', 'minutes', 10, array( new Drive_File( 'pdf1', 'Minutes 2026.pdf', 'application/pdf' ) ) );

		$request = new WP_REST_Request( 'GET', '/skaut-drive-documents/v1/search' );
		$request->set_param( 'base', array( 'root' ) );
		$request->set_param( 'signature', Signature::sign_path( array( 'root' ), 'public' ) );
		$request->set_param( 'options', '{"limit":10}' );
		$request->set_param( 'query', 'minutes' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 1, $response->get_data()['count'] );
		$this->assertStringContainsString( 'Minutes 2026.pdf', $response->get_data()['html'] );

		$request->set_param( 'signature', 'forged' );
		$this->assertSame( 403, rest_get_server()->dispatch( $request )->get_status() );
	}

	/**
	 * Tests the search block.
	 */
	public function test_search_block(): void {
		$html = do_blocks( '<!-- wp:skaut-drive-documents/search {"placeholder":"Find minutes"} /-->' );

		$this->assertStringContainsString( 'placeholder="Find minutes"', $html );
		$this->assertStringContainsString( 'data-sgdd-signature="' . Signature::sign_path( array( 'root' ), 'public' ) . '"', $html );
		$this->assertMatchesRegularExpression( '/for="(sgdd-search-[^"]+)".*id="\1"/s', $html );
	}

	/**
	 * Tests the check whether a file is in a folder tree.
	 */
	public function test_is_inside(): void {
		$this->assertTrue( Drive_Search::is_inside( 'pdf1', 'sub' ) );
		$this->assertTrue( Drive_Search::is_inside( 'pdf1', 'root' ) );
		$this->assertFalse( Drive_Search::is_inside( 'other', 'root' ) );
	}

	/**
	 * Calls the folder navigation.
	 *
	 * @param list<string> $base The path of the block.
	 * @param string       $signature The signature of the path.
	 * @param list<string> $path The subfolders opened.
	 * @param string       $options The display options as JSON.
	 */
	private function folder( array $base, string $signature, array $path, string $options = '{}' ): WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/skaut-drive-documents/v1/folder' );
		$request->set_param( 'base', $base );
		$request->set_param( 'signature', $signature );
		$request->set_param( 'path', $path );
		$request->set_param( 'options', $options );

		return rest_get_server()->dispatch( $request );
	}
}
