<?php
/**
 * Contains the Advanced_Settings_Page class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Admin;

use Sgdd\Options;

/**
 * The advanced settings page: the defaults of the blocks and caching.
 */
final class Advanced_Settings_Page {

	public const SLUG = 'sgdd_advanced';

	/**
	 * Registers the sections and fields of the page.
	 */
	public static function register(): void {
		add_settings_section(
			'sgdd_documents',
			__( 'Documents', 'skaut-drive-documents' ),
			'__return_null',
			self::SLUG
		);
		Options::$embed_height->add_field();

		add_settings_section(
			'sgdd_folders',
			__( 'Folders', 'skaut-drive-documents' ),
			array( self::class, 'folders_html' ),
			self::SLUG
		);
		Options::$folder_layout->add_field();
		Options::$order_by->add_field();
		Options::$cache_minutes->add_field();
	}

	/**
	 * Renders the page.
	 */
	public static function html(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap sgdd-settings">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		settings_errors();
		echo '<p>' . esc_html__( 'These are the defaults used by the blocks. Each block can override them.', 'skaut-drive-documents' ) . '</p>';
		echo '<form action="options.php" method="post">';
		settings_fields( self::SLUG );
		do_settings_sections( self::SLUG );
		submit_button();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Renders the header of the folders section with a button to clear the cache.
	 */
	public static function folders_html(): void {
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=sgdd_advanced&action=clear_cache' ), 'clear_cache' ) ) . '">' . esc_html__( 'Clear the cache now', 'skaut-drive-documents' ) . '</a></p>';
	}
}
