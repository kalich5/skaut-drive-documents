<?php
/**
 * Contains the Network_Test class.
 *
 * @package skaut-drive-documents
 */

use Sgdd\Drive;
use Sgdd\Google_Client;
use Sgdd\Network;

/**
 * Tests the network settings of a multisite network: separate or shared connections to Google Drive.
 *
 * @covers \Sgdd\Network
 * @covers \Sgdd\Drive::transient_name
 */
final class Network_Test extends WP_UnitTestCase {

	/**
	 * The ID of a site which isn't the main one.
	 *
	 * @var int
	 */
	private int $site;

	/**
	 * Activates the plugin for the whole network and creates another site.
	 */
	public function set_up(): void {
		parent::set_up();

		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs a multisite network.' );
		}

		update_site_option( 'active_sitewide_plugins', array( plugin_basename( SGDD_FILE ) => time() ) );
		$this->site = self::factory()->blog->create();
	}

	/**
	 * Tests that each site has its own settings by default.
	 */
	public function test_separate_by_default(): void {
		update_option( 'sgdd_client_id', 'main-client' );

		$this->assertFalse( Network::is_shared() );
		$this->assertSame( 'main-client', get_option( 'sgdd_client_id' ) );
		$this->assertSame( '', $this->on_site( static fn (): mixed => get_option( 'sgdd_client_id', '' ) ) );
		$this->assertFalse( get_site_option( 'sgdd_client_id', false ) );
	}

	/**
	 * Tests that in the shared mode, the connection is read from and written to the network options.
	 */
	public function test_shared_settings(): void {
		Network::set_mode( Network::MODE_SHARED );
		update_option( 'sgdd_client_id', 'shared-client' );
		update_option( 'sgdd_root_path', array( 'root', 'folder' ) );

		$this->assertTrue( Network::is_shared() );
		$this->assertSame( 'shared-client', get_site_option( 'sgdd_client_id' ) );
		$this->assertSame( 'shared-client', $this->on_site( static fn (): mixed => get_option( 'sgdd_client_id' ) ) );
		$this->assertSame( array( 'root', 'folder' ), $this->on_site( static fn (): mixed => get_option( 'sgdd_root_path' ) ) );

		// The settings of the site itself are kept, but not used.
		$this->on_site(
			static function (): void {
				Network::set_mode( Network::MODE_SITE );
				update_option( 'sgdd_client_id', 'own-client' );
				Network::set_mode( Network::MODE_SHARED );
			}
		);
		$this->assertSame( 'shared-client', $this->on_site( static fn (): mixed => get_option( 'sgdd_client_id' ) ) );

		Network::set_mode( Network::MODE_SITE );
		$this->assertSame( 'own-client', $this->on_site( static fn (): mixed => get_option( 'sgdd_client_id' ) ) );
	}

	/**
	 * Tests that the access token of the main site becomes the shared one when switching to the shared mode.
	 */
	public function test_copies_main_site(): void {
		update_option( Google_Client::TOKEN_OPTION, array( 'access_token' => 'main' ) );
		update_option( 'sgdd_root_path', array( 'root', 'main-folder' ) );

		Network::set_mode( Network::MODE_SHARED );

		$this->assertSame( array( 'access_token' => 'main' ), get_site_option( Google_Client::TOKEN_OPTION ) );
		$this->assertTrue( $this->on_site( static fn (): bool => Google_Client::is_authorized() ) );
		$this->assertSame( array( 'root', 'main-folder' ), $this->on_site( static fn (): mixed => get_option( 'sgdd_root_path' ) ) );

		Network::delete_option( Google_Client::TOKEN_OPTION );

		$this->assertFalse( Google_Client::is_authorized() );
		$this->assertFalse( $this->on_site( static fn (): bool => Google_Client::is_authorized() ) );
	}

	/**
	 * Tests who can change the connection.
	 */
	public function test_capabilities(): void {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );

		$this->assertTrue( Network::can_edit_connection() );

		Network::set_mode( Network::MODE_SHARED );

		$this->assertFalse( Network::can_edit_connection() );
		$this->assertSame( 'manage_network_options', apply_filters( 'option_page_capability_sgdd_basic', 'manage_options' ) );

		grant_super_admin( $admin );

		$this->assertTrue( Network::can_edit_connection() );
		$this->assertFalse( $this->on_site( static fn (): bool => Network::can_edit_connection() ) );
		$this->assertStringContainsString( 'page=sgdd_basic', $this->on_site( static fn (): string => Network::settings_url() ) );
		$this->assertSame( get_admin_url( get_main_site_id(), 'admin.php?page=sgdd_basic' ), $this->on_site( static fn (): string => Network::settings_url() ) );
	}

	/**
	 * Tests that the cache of the shared connection is separate from the cache of the site's own connection, and shared by all sites.
	 */
	public function test_cache(): void {
		$own = Drive::transient_name( 'key' );
		Network::set_mode( Network::MODE_SHARED );
		$shared = Drive::transient_name( 'key' );

		$this->assertNotSame( $own, $shared );
		$this->assertSame( $shared, $this->on_site( static fn (): string => Drive::transient_name( 'key' ) ) );

		$this->on_site( static fn () => Drive::clear_cache() );

		$this->assertNotSame( $shared, Drive::transient_name( 'key' ) );
	}

	/**
	 * Tests that the mode only applies when the plugin is activated for the whole network.
	 */
	public function test_not_network_active(): void {
		update_site_option( 'active_sitewide_plugins', array() );
		update_site_option( Network::MODE_OPTION, Network::MODE_SHARED );

		$this->assertFalse( Network::is_network_active() );
		$this->assertFalse( Network::is_shared() );
	}

	/**
	 * Runs a function on the other site.
	 *
	 * @param callable $callback The function.
	 */
	private function on_site( callable $callback ): mixed {
		switch_to_blog( $this->site );
		$result = $callback();
		restore_current_blog();

		return $result;
	}
}
