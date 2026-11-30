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

/**
 * Renders the Drive folder block: a list of the files in a folder.
 */
final class Folder_Block {

	/**
	 * Renders the block.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 * @param array<string, mixed> $wrapper Extra attributes of the wrapper element, used by the legacy block.
	 */
	public static function render( array $attributes, array $wrapper = array() ): string {
		$path = Drive::sanitize_path( $attributes['path'] ?? array() );

		if ( array() === $path ) {
			$path = array( Options::$root_path->get_root_id() );
		}

		$options = self::options( $attributes );
		$order   = Markup::string_attribute( $attributes, 'orderBy' );
		$order   = Options::$order_by->is_valid( $order ) ? $order : Options::$order_by->get();

		try {
			Drive::check_path( $path );
			$files = Drive::list_folder( Drive::last( $path ), $order );
		} catch ( Sgdd_Exception $e ) {
			return Markup::error( $e->getMessage() );
		}

		if ( ! Markup::bool_attribute( $attributes, 'showSubfolders', true ) ) {
			$files = array_values( array_filter( $files, static fn ( Drive_File $file ): bool => ! $file->is_folder() ) );
		}

		$html = '';
		$name = Markup::string_attribute( $attributes, 'folderName' );

		if ( '' !== $name && Markup::bool_attribute( $attributes, 'showTitle', false ) ) {
			$html .= '<h3 class="sgdd-folder__title">' . esc_html( $name ) . '</h3>';
		}

		$html .= self::items( $files, $options, $attributes['columns'] ?? 3 );

		$wrapper_style = isset( $wrapper['style'] ) && is_string( $wrapper['style'] ) ? array( 'style' => $wrapper['style'] ) : array();

		return '<div ' . Document_Block::wrapper_attributes( 'sgdd-folder sgdd-folder--' . $options['layout'], $wrapper_style ) . '>' . $html . '</div>';
	}

	/**
	 * Returns the display options of the block.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 *
	 * @return array{layout: string, preview: bool, showDate: bool, showSize: bool, showDownload: bool}
	 */
	private static function options( array $attributes ): array {
		$layout = Markup::string_attribute( $attributes, 'layout' );

		return array(
			'layout'       => Options::$folder_layout->is_valid( $layout ) ? $layout : Options::$folder_layout->get(),
			'preview'      => 'drive' !== Markup::string_attribute( $attributes, 'openMode', 'preview' ),
			'showDate'     => Markup::bool_attribute( $attributes, 'showDate', true ),
			'showSize'     => Markup::bool_attribute( $attributes, 'showSize', true ),
			'showDownload' => Markup::bool_attribute( $attributes, 'showDownload', true ),
		);
	}

	/**
	 * Renders the items of the folder.
	 *
	 * @param list<Drive_File>                                                                         $files The files.
	 * @param array{layout: string, preview: bool, showDate: bool, showSize: bool, showDownload: bool} $options The display options.
	 * @param mixed                                                                                    $columns The number of columns of the grid.
	 */
	private static function items( array $files, array $options, mixed $columns ): string {
		if ( array() === $files ) {
			return '<p class="sgdd-folder__empty">' . esc_html__( 'This folder is empty.', 'skaut-drive-documents' ) . '</p>';
		}

		$columns = is_numeric( $columns ) ? max( 1, min( 8, intval( $columns ) ) ) : 3;
		$html    = '<ul class="sgdd-folder__items" style="--sgdd-columns:' . $columns . '">';

		foreach ( $files as $file ) {
			$html .= self::item( $file, $options );
		}

		return $html . '</ul>';
	}

	/**
	 * Returns the date and size of a file, as chosen in the options.
	 *
	 * @param Drive_File                                                                               $file The file.
	 * @param array{layout: string, preview: bool, showDate: bool, showSize: bool, showDownload: bool} $options The display options.
	 *
	 * @return list<string>
	 */
	private static function meta( Drive_File $file, array $options ): array {
		$meta = array();
		$time = $options['showDate'] ? strtotime( $file->modified_time ) : false;
		$date = false !== $time ? wp_date( strval( get_option( 'date_format' ) ), $time ) : false;

		if ( false !== $date ) {
			$meta[] = '<time datetime="' . esc_attr( $file->modified_time ) . '">' . esc_html( $date ) . '</time>';
		}

		if ( $options['showSize'] && null !== $file->size ) {
			$meta[] = esc_html( strval( size_format( $file->size, 1 ) ) );
		}

		return $meta;
	}

	/**
	 * Renders one item of the folder.
	 *
	 * @param Drive_File                                                                               $file The file.
	 * @param array{layout: string, preview: bool, showDate: bool, showSize: bool, showDownload: bool} $options The display options.
	 */
	private static function item( Drive_File $file, array $options ): string {
		$kind     = $file->kind();
		$open_url = Drive_File::open_url_for( $file->id, $kind );
		$preview  = $options['preview'] ? ' data-sgdd-preview="' . esc_url( Drive_File::preview_url_for( $file->id, $kind ) ) . '"' : '';

		$meta = self::meta( $file, $options );

		$visual = Markup::badge( $kind );

		if ( 'grid' === $options['layout'] && '' !== $file->thumbnail_link ) {
			$visual = '<span class="sgdd-item__thumb">' . $visual . '<img src="' . esc_url( $file->thumbnail_link ) . '" alt="" loading="lazy" referrerpolicy="no-referrer"></span>';
		}

		$html  = '<li class="sgdd-item sgdd-kind-' . esc_attr( $kind ) . '">';
		$html .= '<a class="sgdd-item__link" href="' . esc_url( $open_url ) . '" target="_blank" rel="noopener noreferrer"' . $preview . '>';
		$html .= $visual;
		$html .= '<span class="sgdd-item__text"><span class="sgdd-item__name">' . esc_html( $file->name ) . '</span>';

		if ( array() !== $meta ) {
			$html .= '<span class="sgdd-item__meta">' . implode( ' · ', $meta ) . '</span>';
		}

		$html .= '</span></a>';

		$download_url = Drive_File::download_url_for( $file->id, $kind );

		if ( $options['showDownload'] && null !== $download_url ) {
			$html .= '<a class="sgdd-item__download" href="' . esc_url( $download_url ) . '" target="_blank" rel="noopener noreferrer" download aria-label="' .
				/* translators: %s: The name of a file */
				esc_attr( sprintf( __( 'Download %s', 'skaut-drive-documents' ), $file->name ) ) .
				'"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M11 3h2v9.2l3.3-3.3 1.4 1.4L12 16 6.3 10.3l1.4-1.4L11 12.2V3zM4 18h16v2H4v-2z"/></svg></a>';
		}

		return $html . '</li>';
	}
}
