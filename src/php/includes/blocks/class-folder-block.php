<?php
/**
 * Contains the Folder_Block class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Drive;
use Sgdd\Drive_File;
use Sgdd\Exceptions\Sgdd_Exception;
use Sgdd\Options;
use Sgdd\Rest\Rest_Controller;
use Sgdd\Signature;

/**
 * Renders the Drive folder block: a list of the files in a folder, with navigation into subfolders on the page.
 */
final class Folder_Block {

	/**
	 * Renders the block.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 */
	public static function render( array $attributes ): string {
		$options = List_Options::from_attributes( $attributes );

		if ( ! Access::allowed( $options->visibility ) ) {
			return Access::login_message();
		}

		$path = Drive::sanitize_path( $attributes['path'] ?? array() );

		if ( array() === $path ) {
			$path = array( Options::$root_path->get_root_id() );
		}

		try {
			Drive::check_path( $path );
			$content = self::content( $path, $attributes );
		} catch ( Sgdd_Exception $e ) {
			return Markup::error( $e->getMessage() );
		}

		$html = '';
		$name = Markup::string_attribute( $attributes, 'folderName' );

		if ( '' !== $name && Markup::bool_attribute( $attributes, 'showTitle', false ) ) {
			$html .= '<h3 class="sgdd-folder__title">' . esc_html( $name ) . '</h3>';
		}

		if ( $options->navigate ) {
			$html .= '<nav class="sgdd-folder__path" aria-label="' . esc_attr__( 'Folder path', 'skaut-drive-documents' ) . '" hidden></nav>';
		}

		$html .= '<div class="sgdd-folder__content" aria-live="polite">' . $content . '</div>';

		$wrapper = array( 'class' => 'sgdd-folder sgdd-folder--' . $options->layout );

		if ( $options->navigate ) {
			$wrapper = array_merge( $wrapper, self::navigation_data( $path, $attributes, $options ) );
		}

		return '<div ' . get_block_wrapper_attributes( $wrapper ) . '>' . $html . '</div>';
	}

	/**
	 * Renders the files of a folder. The path must already be checked.
	 *
	 * @param list<string>         $path The path to the folder.
	 * @param array<string, mixed> $attributes The block attributes.
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function content( array $path, array $attributes ): string {
		$order = Markup::string_attribute( $attributes, 'orderBy' );
		$order = Options::$order_by->is_valid( $order ) ? $order : Options::$order_by->get();
		$files = Drive::list_folder( Drive::last( $path ), $order );

		if ( ! Markup::bool_attribute( $attributes, 'showSubfolders', true ) ) {
			$files = array_values( array_filter( $files, static fn ( Drive_File $file ): bool => ! $file->is_folder() ) );
		}

		return File_List::render( $files, List_Options::from_attributes( $attributes ), __( 'This folder is empty.', 'skaut-drive-documents' ) );
	}

	/**
	 * Returns the data attributes the frontend script needs to open subfolders in the block.
	 *
	 * The path of the block is signed, so the navigation can't leave it.
	 *
	 * @param list<string>         $path The path to the folder of the block.
	 * @param array<string, mixed> $attributes The block attributes.
	 * @param List_Options         $options The display options.
	 *
	 * @return array<string, string>
	 */
	private static function navigation_data( array $path, array $attributes, List_Options $options ): array {
		$settings = array_merge(
			$options->to_attributes(),
			array(
				'orderBy'        => Markup::string_attribute( $attributes, 'orderBy' ),
				'showSubfolders' => Markup::bool_attribute( $attributes, 'showSubfolders', true ),
			)
		);
		$data     = array(
			'data-sgdd-base'      => (string) wp_json_encode( $path ),
			'data-sgdd-signature' => Signature::sign_path( $path, $options->visibility ),
			'data-sgdd-options'   => (string) wp_json_encode( $settings ),
			'data-sgdd-api'       => rest_url( Rest_Controller::NAMESPACE . '/folder' ),
			'data-sgdd-root-name' => Markup::string_attribute( $attributes, 'folderName', __( 'Folder', 'skaut-drive-documents' ) ),
		);

		if ( Access::LOGGED_IN === $options->visibility ) {
			$data['data-sgdd-nonce'] = wp_create_nonce( 'wp_rest' );
		}

		return $data;
	}
}
