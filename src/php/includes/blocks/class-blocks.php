<?php
/**
 * Contains the Blocks class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Google_Client;
use Sgdd\Options;
use Sgdd\Plugin;
use Sgdd\Rest\Rest_Controller;

/**
 * Registers the blocks of the plugin.
 */
final class Blocks {

	/**
	 * Registers the blocks from their metadata.
	 */
	public static function register(): void {
		// The styles of the frontend are shared by the blocks.
		$asset_file = SGDD_DIR . '/build/document/index.asset.php';
		$version    = is_readable( $asset_file ) ? ( require $asset_file )['version'] : SGDD_VERSION;
		wp_register_style( 'sgdd-blocks', Plugin::url( 'build/document/style-index.css' ), array(), $version );
		wp_style_add_data( 'sgdd-blocks', 'path', SGDD_DIR . '/build/document/style-index.css' );

		$blocks = array(
			'document' => array( Document_Block::class, 'render' ),
			'folder'   => array( Folder_Block::class, 'render' ),
			'content'  => array( Content_Block::class, 'render' ),
			'legacy'   => array( Legacy_Block::class, 'render' ),
		);

		foreach ( $blocks as $directory => $render ) {
			$block_type = register_block_type(
				SGDD_DIR . '/build/' . $directory,
				array(
					'render_callback' => static fn ( array $attributes ): string => call_user_func( $render, $attributes ),
				)
			);

			if ( false === $block_type ) {
				continue;
			}

			foreach ( array_merge( $block_type->editor_script_handles, $block_type->view_script_handles ) as $handle ) {
				wp_set_script_translations( $handle, 'skaut-drive-documents', Plugin::languages_dir() );
			}
		}

		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_settings' ) );
	}

	/**
	 * Passes the plugin settings to the block editor.
	 */
	public static function editor_settings(): void {
		wp_add_inline_script(
			'wp-blocks',
			'window.sgddEditor = ' . wp_json_encode(
				array(
					'authorized'   => Google_Client::is_authorized(),
					'settingsUrl'  => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=sgdd_basic' ) : '',
					'restPath'     => '/' . Rest_Controller::NAMESPACE,
					'rootId'       => Options::$root_path->get_root_id(),
					'embedHeight'  => Options::$embed_height->get(),
					'folderLayout' => Options::$folder_layout->get(),
					'orderBy'      => Options::$order_by->get(),
					'orderings'    => Options::ordering_choices(),
				)
			) . ';',
			'before'
		);
	}
}
