<?php
/**
 * Contains the Search_Block class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Drive;
use Sgdd\Exceptions\Sgdd_Exception;
use Sgdd\Options;
use Sgdd\Rest\Public_Rest_Controller;
use Sgdd\Rest\Rest_Controller;
use Sgdd\Signature;

/**
 * Renders the Drive search block: a search field which finds documents by their name and content in a folder and its subfolders.
 *
 * The search runs in the browser through the REST API (`Public_Rest_Controller::search()`).
 */
final class Search_Block {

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
		$path = array() === $path ? array( Options::$root_path->get_root_id() ) : $path;

		try {
			Drive::check_path( $path );
		} catch ( Sgdd_Exception $e ) {
			return Markup::error( $e->getMessage() );
		}

		$field       = 'sgdd-search-' . self::field_id( $path );
		$label       = __( 'Search documents', 'skaut-drive-documents' );
		$placeholder = Markup::string_attribute( $attributes, 'placeholder', __( 'Search documents…', 'skaut-drive-documents' ) );
		$html        = '<form class="sgdd-search__form" role="search">' .
			'<label class="screen-reader-text" for="' . esc_attr( $field ) . '">' . esc_html( $label ) . '</label>' .
			'<input type="search" id="' . esc_attr( $field ) . '" class="sgdd-search__input" name="sgdd_q" minlength="2" maxlength="200" required placeholder="' . esc_attr( $placeholder ) . '">' .
			'<button type="submit" class="sgdd-button sgdd-search__button">' . esc_html__( 'Search', 'skaut-drive-documents' ) . '</button>' .
			'</form>' .
			'<p class="sgdd-search__status" aria-live="polite"></p>' .
			'<div class="sgdd-search__results"></div>' .
			'<noscript><p>' . esc_html__( 'The search needs JavaScript.', 'skaut-drive-documents' ) . '</p></noscript>';

		return '<div ' . get_block_wrapper_attributes( array_merge( array( 'class' => 'sgdd-search sgdd-folder sgdd-folder--' . $options->layout ), self::data( $path, $attributes, $options ) ) ) . '>' . $html . '</div>';
	}

	/**
	 * Returns the data attributes the frontend script needs to search.
	 *
	 * @param list<string>         $path The path to the folder searched.
	 * @param array<string, mixed> $attributes The block attributes.
	 * @param List_Options         $options The display options.
	 *
	 * @return array<string, string>
	 */
	private static function data( array $path, array $attributes, List_Options $options ): array {
		$limit = isset( $attributes['limit'] ) && is_numeric( $attributes['limit'] ) ? max( 1, min( Public_Rest_Controller::MAX_RESULTS, intval( $attributes['limit'] ) ) ) : 10;
		$data  = array(
			'data-sgdd-base'      => (string) wp_json_encode( $path ),
			'data-sgdd-signature' => Signature::sign_path( $path, $options->visibility ),
			'data-sgdd-options'   => (string) wp_json_encode( array_merge( $options->to_attributes(), array( 'limit' => $limit ) ) ),
			'data-sgdd-api'       => rest_url( Rest_Controller::NAMESPACE . '/search' ),
		);

		if ( Access::LOGGED_IN === $options->visibility ) {
			$data['data-sgdd-nonce'] = wp_create_nonce( 'wp_rest' );
		}

		return $data;
	}

	/**
	 * Returns a unique ID for the field of a search block.
	 *
	 * @param list<string> $path The path to the folder searched.
	 */
	private static function field_id( array $path ): string {
		static $count = 0;
		++$count;

		return substr( md5( implode( '/', $path ) ), 0, 8 ) . '-' . $count;
	}
}
