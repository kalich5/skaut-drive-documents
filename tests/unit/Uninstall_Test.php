<?php
/**
 * Contains the Uninstall_Test class.
 *
 * @package skaut-drive-documents
 */

/**
 * Tests that uninstalling the plugin removes its data, on every site of a multisite network.
 *
 * @coversNothing
 */
final class Uninstall_Test extends WP_UnitTestCase {

	/**
	 * Tests the uninstallation.
	 */
	public function test_uninstall(): void {
		$sites = array( get_current_blog_id() );

		if ( is_multisite() ) {
			$sites[] = self::factory()->blog->create();
		}

		foreach ( $sites as $site ) {
			$this->on_site(
				$site,
				static function (): void {
					update_option( 'sgdd_client_id', 'client' );
					set_transient( 'sgdd_1_list_test', array( 'cached' ) );
				}
			);
		}

		update_option( 'unrelated_option', 'kept' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'skaut-drive-documents/skaut-drive-documents.php' );
		}

		require dirname( __DIR__, 2 ) . '/dist/uninstall.php';
		// The uninstallation runs in its own request, so nothing is left in the memory cache.
		wp_cache_flush();

		foreach ( $sites as $site ) {
			$this->on_site(
				$site,
				function () use ( $site ): void {
					$this->assertFalse( get_option( 'sgdd_client_id' ), 'Site ' . $site );
					$this->assertFalse( get_transient( 'sgdd_1_list_test' ), 'Site ' . $site );
				}
			);
		}

		$this->assertSame( 'kept', get_option( 'unrelated_option' ) );
	}

	/**
	 * Runs a function on a site of a multisite network, or on the only site.
	 *
	 * @param int      $site The ID of the site.
	 * @param callable $callback The function.
	 */
	private function on_site( int $site, callable $callback ): void {
		if ( ! is_multisite() ) {
			$callback();
			return;
		}

		switch_to_blog( $site );
		$callback();
		restore_current_blog();
	}
}
