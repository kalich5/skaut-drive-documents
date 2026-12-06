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
	 * The block stores everything needed for rendering, so no request to Google Drive is made. Blocks for logged-in users link to the file proxy of the plugin.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 */
	public static function render( array $attributes ): string {
		$id = Markup::string_attribute( $attributes, 'fileId' );

		if ( 1 !== preg_match( '/^[A-Za-z0-9_-]+$/', $id ) ) {
			return '';
		}

		$visibility = Access::visibility( $attributes );

		if ( ! Access::allowed( $visibility ) ) {
			return Access::login_message();
		}

		$name     = Markup::string_attribute( $attributes, 'fileName', __( 'Document', 'skaut-drive-documents' ) );
		$mime     = Markup::string_attribute( $attributes, 'mimeType' );
		$kind     = Drive_File::kind_of( $mime );
		$links    = new Links( $id, $kind, $mime, $visibility );
		$edit_url = Drive_File::edit_url_for( $id, $kind );
		$preview  = $links->preview();
		$mode     = self::mode( Markup::string_attribute( $attributes, 'mode', 'preview' ), null !== $edit_url, null !== $preview );
		$height   = Markup::css_length( $attributes['height'] ?? '', Markup::css_length( Options::$embed_height->get(), '640px' ) );
		$actions  = self::actions( $attributes, $links, $edit_url, $mode );

		$html = '';

		if ( 'link' === $mode || Markup::bool_attribute( $attributes, 'showHeader', true ) ) {
			$html .= '<div class="sgdd-doc__header">' . Markup::badge( $kind ) .
				'<span class="sgdd-doc__title">' . esc_html( $name ) . '</span>' .
				( '' !== $actions ? '<span class="sgdd-doc__actions">' . $actions . '</span>' : '' ) .
				'</div>';
		}

		if ( 'link' !== $mode ) {
			$frame_url = 'edit' === $mode ? strval( $edit_url ) : strval( $preview );
			$html     .= '<div class="sgdd-doc__frame" style="height:' . esc_attr( $height ) . '">' .
				'<iframe src="' . esc_url( $frame_url ) . '" title="' . esc_attr( $name ) . '" loading="lazy" allow="autoplay; fullscreen; clipboard-write" allowfullscreen></iframe>' .
				'</div>';
		}

		if ( 'edit' === $mode ) {
			$html .= '<p class="sgdd-doc__note">' . esc_html__( 'To edit the document, sign in to a Google account which has been given edit access to it.', 'skaut-drive-documents' ) . '</p>';
		}

		$classes = 'sgdd-doc sgdd-kind-' . $kind . ' sgdd-doc--' . $mode;

		return '<figure ' . get_block_wrapper_attributes( array( 'class' => $classes ) ) . '>' . $html . '</figure>';
	}

	/**
	 * Returns a valid display mode: `preview`, `edit` or `link`.
	 *
	 * @param string $mode The mode chosen in the block.
	 * @param bool   $is_editable Whether the file can be edited in Google Drive.
	 * @param bool   $has_preview Whether the file can be previewed, which files sent through the website can't always be.
	 */
	private static function mode( string $mode, bool $is_editable, bool $has_preview ): string {
		if ( 'link' === $mode || ( 'edit' === $mode && $is_editable ) ) {
			return $mode;
		}

		return $has_preview ? 'preview' : 'link';
	}

	/**
	 * Returns the action buttons of the document.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 * @param Links                $links The links of the file.
	 * @param string|null          $edit_url The URL of the Google editor, if the file can be edited.
	 * @param string               $mode The display mode.
	 */
	private static function actions( array $attributes, Links $links, ?string $edit_url, string $mode ): string {
		$actions      = '';
		$download_url = $links->download();

		if ( Markup::bool_attribute( $attributes, 'showOpen', true ) ) {
			$actions .= Markup::button( $links->open(), __( 'Open', 'skaut-drive-documents' ), 'open' );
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
