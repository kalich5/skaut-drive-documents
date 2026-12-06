<?php
/**
 * Removes all the data of the plugin when it is uninstalled, on every site of a multisite network.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Removes the options and the cache of the plugin on the current site.
 */
function sgdd_uninstall_site(): void {
	global $wpdb;

	foreach ( array( 'access_token', 'client_id', 'client_secret', 'root_path', 'embed_height', 'folder_type', 'order_by', 'cache_minutes', 'cache_generation', 'redirect_uri', 'embed_width', 'list_width', 'grid_cols' ) as $option ) {
		delete_option( 'sgdd_' . $option );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Transients with a dynamic name can only be removed directly.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_sgdd_' ) . '%', $wpdb->esc_like( '_transient_timeout_sgdd_' ) . '%' ) );
}

if ( ! is_multisite() ) {
	sgdd_uninstall_site();
	return;
}

foreach ( array( 'sgdd_network_mode', 'sgdd_client_id', 'sgdd_client_secret', 'sgdd_access_token', 'sgdd_root_path', 'sgdd_cache_generation' ) as $sgdd_option ) {
	delete_site_option( $sgdd_option );
}

foreach ( get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) as $sgdd_site_id ) {
	switch_to_blog( intval( $sgdd_site_id ) );
	sgdd_uninstall_site();
	restore_current_blog();
}
