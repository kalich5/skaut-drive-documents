<?php
/**
 * Removes all the data of the plugin when it is uninstalled.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'access_token', 'client_id', 'client_secret', 'root_path', 'embed_height', 'folder_type', 'order_by', 'cache_minutes', 'cache_generation', 'redirect_uri', 'embed_width', 'list_width', 'grid_cols' ) as $sgdd_option ) {
	delete_option( 'sgdd_' . $sgdd_option );
}

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Transients with a dynamic name can only be removed directly.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_sgdd_' ) . '%', $wpdb->esc_like( '_transient_timeout_sgdd_' ) . '%' ) );
