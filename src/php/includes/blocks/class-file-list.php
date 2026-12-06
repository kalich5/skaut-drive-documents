<?php
/**
 * Contains the File_List class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Drive_File;

/**
 * Renders a list of files, shared by the folder, search and recent changes blocks.
 */
final class File_List {

	/**
	 * Renders the list.
	 *
	 * @param list<Drive_File> $files The files.
	 * @param List_Options     $options The display options.
	 * @param string           $empty The message shown when there are no files.
	 */
	public static function render( array $files, List_Options $options, string $empty ): string {
		if ( array() === $files ) {
			return '<p class="sgdd-folder__empty">' . esc_html( $empty ) . '</p>';
		}

		$html = '<ul class="sgdd-folder__items" style="--sgdd-columns:' . $options->columns . '">';

		foreach ( $files as $file ) {
			$html .= self::item( $file, $options );
		}

		return $html . '</ul>';
	}

	/**
	 * Renders one item.
	 *
	 * @param Drive_File   $file The file.
	 * @param List_Options $options The display options.
	 */
	private static function item( Drive_File $file, List_Options $options ): string {
		$kind  = $file->kind();
		$links = Links::for_file( $file, $options->visibility );
		$meta  = self::meta( $file, $options );

		$html  = '<li class="sgdd-item sgdd-kind-' . esc_attr( $kind ) . '">';
		$html .= '<a class="sgdd-item__link" href="' . esc_url( $links->open() ) . '" target="_blank" rel="noopener noreferrer"' . self::link_data( $file, $links, $options ) . '>';
		$html .= self::visual( $file, $options );
		$html .= '<span class="sgdd-item__text"><span class="sgdd-item__name">' . esc_html( $file->name ) . '</span>';

		if ( array() !== $meta ) {
			$html .= '<span class="sgdd-item__meta">' . implode( ' · ', $meta ) . '</span>';
		}

		$html .= '</span></a>';

		$download_url = $links->download();

		if ( $options->show_download && null !== $download_url ) {
			$html .= '<a class="sgdd-item__download" href="' . esc_url( $download_url ) . '" target="_blank" rel="noopener noreferrer" download aria-label="' .
				/* translators: %s: The name of a file */
				esc_attr( sprintf( __( 'Download %s', 'skaut-drive-documents' ), $file->name ) ) .
				'"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M11 3h2v9.2l3.3-3.3 1.4 1.4L12 16 6.3 10.3l1.4-1.4L11 12.2V3zM4 18h16v2H4v-2z"/></svg></a>';
		}

		return $html . '</li>';
	}

	/**
	 * Returns the data attributes of the link: the folder to open in the block, or the preview.
	 *
	 * @param Drive_File   $file The file.
	 * @param Links        $links The links of the file.
	 * @param List_Options $options The display options.
	 */
	private static function link_data( Drive_File $file, Links $links, List_Options $options ): string {
		if ( $file->is_folder() ) {
			return $options->navigate ? ' data-sgdd-folder="' . esc_attr( $file->id ) . '"' : '';
		}

		$preview = $options->preview ? $links->preview() : null;

		return null !== $preview ? ' data-sgdd-preview="' . esc_url( $preview ) . '"' : '';
	}

	/**
	 * Returns the badge or the thumbnail of a file.
	 *
	 * Thumbnails are only shown in public blocks: they come from Google and would reveal private files.
	 *
	 * @param Drive_File   $file The file.
	 * @param List_Options $options The display options.
	 */
	private static function visual( Drive_File $file, List_Options $options ): string {
		$visual = Markup::badge( $file->kind() );

		if ( 'grid' !== $options->layout || '' === $file->thumbnail_link || Access::PUBLIC !== $options->visibility ) {
			return $visual;
		}

		return '<span class="sgdd-item__thumb">' . $visual . '<img src="' . esc_url( $file->thumbnail_link ) . '" alt="" loading="lazy" referrerpolicy="no-referrer"></span>';
	}

	/**
	 * Returns the date and size of a file, as chosen in the options.
	 *
	 * @param Drive_File   $file The file.
	 * @param List_Options $options The display options.
	 *
	 * @return list<string>
	 */
	private static function meta( Drive_File $file, List_Options $options ): array {
		$meta = array();
		$time = $options->show_date ? strtotime( $file->modified_time ) : false;
		$date = false !== $time ? wp_date( strval( get_option( 'date_format' ) ), $time ) : false;

		if ( false !== $date ) {
			$meta[] = '<time datetime="' . esc_attr( $file->modified_time ) . '">' . esc_html( $date ) . '</time>';
		}

		if ( $options->show_size && null !== $file->size ) {
			$meta[] = esc_html( strval( size_format( $file->size, 1 ) ) );
		}

		return $meta;
	}
}
