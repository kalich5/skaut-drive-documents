<?php
/**
 * Contains the Document_Block class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Drive_File;
use Sgdd\Options;

/**
 * Renders the Drive document block: one file embedded in the page.
 */
final class Document_Block {

	/**
	 * Renders the block.
	 *
	 * The block stores everything needed for rendering, so no request to Google Drive is made.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 * @param array<string, mixed> $wrapper Extra attributes of the wrapper element, used by the legacy block.
	 */
	public static function render( array $attributes, array $wrapper = array() ): string {
		$id = Markup::string_attribute( $attributes, 'fileId' );

		if ( 1 !== preg_match( '/^[A-Za-z0-9_-]+$/', $id ) ) {
			return '';
		}

		$name     = Markup::string_attribute( $attributes, 'fileName', __( 'Document', 'skaut-drive-documents' ) );
		$kind     = Drive_File::kind_of( Markup::string_attribute( $attributes, 'mimeType' ) );
		$edit_url = Drive_File::edit_url_for( $id, $kind );
		$mode     = self::mode( Markup::string_attribute( $attributes, 'mode', 'preview' ), null !== $edit_url );
		$height   = Markup::css_length( $attributes['height'] ?? '', Markup::css_length( Options::$embed_height->get(), '640px' ) );
		$actions  = self::actions( $attributes, $id, $kind, $mode );

		$html = '';

		if ( 'link' === $mode || Markup::bool_attribute( $attributes, 'showHeader', true ) ) {
			$html .= '<div class="sgdd-doc__header">' . Markup::badge( $kind ) .
				'<span class="sgdd-doc__title">' . esc_html( $name ) . '</span>' .
				( '' !== $actions ? '<span class="sgdd-doc__actions">' . $actions . '</span>' : '' ) .
				'</div>';
		}

		if ( 'link' !== $mode ) {
			$frame_url = 'edit' === $mode ? strval( $edit_url ) : Drive_File::preview_url_for( $id, $kind );
			$html     .= '<div class="sgdd-doc__frame" style="height:' . esc_attr( $height ) . '">' .
				'<iframe src="' . esc_url( $frame_url ) . '" title="' . esc_attr( $name ) . '" loading="lazy" allow="autoplay; fullscreen; clipboard-write" allowfullscreen></iframe>' .
				'</div>';
		}

		if ( 'edit' === $mode ) {
			$html .= '<p class="sgdd-doc__note">' . esc_html__( 'To edit the document, sign in to a Google account which has been given edit access to it.', 'skaut-drive-documents' ) . '</p>';
		}

		$classes = 'sgdd-doc sgdd-kind-' . $kind . ' sgdd-doc--' . $mode;

		return '<figure ' . self::wrapper_attributes( $classes, $wrapper ) . '>' . $html . '</figure>';
	}

	/**
	 * Returns the attributes of the wrapper element.
	 *
	 * @param string               $classes The classes of the wrapper.
	 * @param array<string, mixed> $wrapper Extra attributes of the wrapper, e.g. the width of a legacy block.
	 */
	public static function wrapper_attributes( string $classes, array $wrapper ): string {
		$extra = array( 'class' => $classes );

		if ( isset( $wrapper['style'] ) && is_string( $wrapper['style'] ) ) {
			$extra['style'] = $wrapper['style'];
		}

		return get_block_wrapper_attributes( $extra );
	}

	/**
	 * Returns a valid display mode: `preview`, `edit` or `link`.
	 *
	 * @param string $mode The mode chosen in the block.
	 * @param bool   $is_editable Whether the file can be edited in Google Drive.
	 */
	private static function mode( string $mode, bool $is_editable ): string {
		if ( 'link' === $mode || ( 'edit' === $mode && $is_editable ) ) {
			return $mode;
		}

		return 'preview';
	}

	/**
	 * Returns the action buttons of the document.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 * @param string               $id The ID of the file.
	 * @param string               $kind The kind of the file.
	 * @param string               $mode The display mode.
	 */
	private static function actions( array $attributes, string $id, string $kind, string $mode ): string {
		$actions      = '';
		$download_url = Drive_File::download_url_for( $id, $kind );
		$edit_url     = Drive_File::edit_url_for( $id, $kind );

		if ( Markup::bool_attribute( $attributes, 'showOpen', true ) ) {
			$actions .= Markup::button( Drive_File::open_url_for( $id, $kind ), __( 'Open', 'skaut-drive-documents' ), 'open' );
		}

		if ( null !== $download_url && Markup::bool_attribute( $attributes, 'showDownload', true ) ) {
			$actions .= Markup::button( $download_url, __( 'Download', 'skaut-drive-documents' ), 'download', true );
		}

		if ( null !== $edit_url && 'edit' !== $mode && Markup::bool_attribute( $attributes, 'showEdit', false ) ) {
			$actions .= Markup::button( $edit_url, __( 'Edit in Google', 'skaut-drive-documents' ), 'edit' );
		}

		return $actions;
	}
}
