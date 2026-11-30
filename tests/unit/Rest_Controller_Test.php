<?php
/**
 * Contains the Rest_Controller_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Tests\Drive_Fixtures;

/**
 * Tests the REST API of the plugin.
 *
 * @covers \Sgdd\Rest\Rest_Controller
 */
final class Rest_Controller_Test extends WP_UnitTestCase {

	/**
	 * Tests that the routes are registered.
	 */
	public function test_routes(): void {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/skaut-drive-documents/v1/browse', $routes );
		$this->assertArrayHasKey( '/skaut-drive-documents/v1/sharing', $routes );
		$this->assertArrayHasKey( '/skaut-drive-documents/v1/root-selection', $routes );
	}

	/**
	 * Tests that visitors and subscribers can't browse Google Drive.
	 */
	public function test_permissions(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		foreach ( array( '/browse', '/sharing', '/root-selection' ) as $route ) {
			$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/skaut-drive-documents/v1' . $route ) );
			$this->assertSame( 403, $response->get_status(), $route );
		}
	}

	/**
	 * Tests browsing the root folder.
	 */
	public function test_browse(): void {
		Drive_Fixtures::authorize();
		Drive_Fixtures::folder( 'root', Drive_Fixtures::files() );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/skaut-drive-documents/v1/browse' ) );
		$data     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'root', $data['path'][0]['id'] );
		$this->assertCount( 3, $data['items'] );
		$this->assertSame( 'pdf', $data['items'][1]['kind'] );
	}

	/**
	 * Tests that a folder outside of the root folder can't be browsed.
	 */
	public function test_browse_outside_root(): void {
		Drive_Fixtures::authorize();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		$request = new WP_REST_Request( 'GET', '/skaut-drive-documents/v1/browse' );
		$request->set_param( 'path', array( 'other' ) );

		$this->assertSame( 403, rest_get_server()->dispatch( $request )->get_status() );
	}

	/**
	 * Tests the error when the plugin is not authorized.
	 */
	public function test_not_authorized(): void {
		delete_option( 'sgdd_access_token' );
		update_option( 'sgdd_cache_minutes', 0 );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/skaut-drive-documents/v1/browse' ) );

		$this->assertSame( 503, $response->get_status() );
	}
}
