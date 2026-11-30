<?php
/**
 * Contains the Spreadsheet_Content class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

/**
 * Converts a Google Sheets spreadsheet exported as HTML to clean tables.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the DOM classes.
 */
final class Spreadsheet_Content extends Html_Cleaner {

	/**
	 * Converts a Google Sheets spreadsheet exported as a zip of HTML files, one per sheet.
	 *
	 * @param string $zip The exported zip.
	 *
	 * @return list<array{name: string, html: string}> The sheets, each as an HTML table.
	 */
	public static function from_spreadsheet( string $zip ): array {
		$file = wp_tempnam( 'sgdd-sheets' );
		file_put_contents( $file, $zip ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A temporary file.
		$archive = new ZipArchive();
		$sheets  = array();

		if ( true === $archive->open( $file ) ) {
			for ( $i = 0; $i < $archive->numFiles; ++$i ) {
				$name = strval( $archive->getNameIndex( $i ) );

				if ( ! str_ends_with( $name, '.html' ) || str_contains( $name, '/' ) ) {
					continue;
				}

				$sheets[] = array(
					'name' => substr( $name, 0, -5 ),
					'html' => self::from_sheet( strval( $archive->getFromIndex( $i ) ) ),
				);
			}

			$archive->close();
		}

		wp_delete_file( $file );

		return $sheets;
	}

	/**
	 * Converts one sheet of a spreadsheet exported as HTML to a clean table.
	 *
	 * The row numbers and column letters added by Google are removed, as are the empty rows and columns at the end.
	 *
	 * @param string $html The exported HTML of the sheet.
	 */
	public static function from_sheet( string $html ): string {
		$dom = self::load( $html );

		if ( null === $dom ) {
			return '';
		}

		$rows = self::trim_rows( self::rows( $dom ) );

		if ( array() === $rows ) {
			return '';
		}

		$html = '<table><tbody>';

		foreach ( $rows as $cells ) {
			$html .= '<tr>' . implode( '', array_column( $cells, 'html' ) ) . '</tr>';
		}

		return wp_kses_post( $html . '</tbody></table>' );
	}

	/**
	 * Reads the cells of a sheet.
	 *
	 * @param DOMDocument $dom The exported sheet.
	 *
	 * @return list<list<array{html: string, empty: bool, span: int}>>
	 */
	private static function rows( DOMDocument $dom ): array {
		$styles = Css_Style::from_document( $dom );
		$rows   = array();
		$query  = ( new DOMXPath( $dom ) )->query( '//table//tbody/tr' );

		foreach ( false !== $query ? $query : array() as $row ) {
			$cells = array();

			foreach ( $row instanceof DOMElement ? $row->childNodes : array() as $cell ) {
				// The cells of the frozen rows and columns divider are added by Google.
				if ( $cell instanceof DOMElement && 'td' === $cell->nodeName && ! str_contains( $cell->getAttribute( 'class' ), 'freezebar' ) ) {
					$cells[] = self::sheet_cell( $cell, $styles );
				}
			}

			$rows[] = $cells;
		}

		return $rows;
	}

	/**
	 * Converts a cell of a sheet.
	 *
	 * @param DOMElement                                                                                                        $cell The cell.
	 * @param array<string, array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string}> $styles The formatting of the classes.
	 *
	 * @return array{html: string, empty: bool, span: int}
	 */
	private static function sheet_cell( DOMElement $cell, array $styles ): array {
		$content = '';

		foreach ( $cell->childNodes as $child ) {
			$content .= self::convert( $child, $styles );
		}

		$empty = '' === trim( wp_strip_all_tags( $content ) ) && ! str_contains( $content, '<img' );
		$style = Css_Style::of_element( $cell, $styles );

		return array(
			'html'  => self::element( $cell, 'td', self::format( $content, $style ), $style ),
			'empty' => $empty,
			'span'  => max( 1, intval( $cell->getAttribute( 'colspan' ) ) ),
		);
	}

	/**
	 * Removes the empty rows at the end and the empty columns on the right of a sheet.
	 *
	 * @param list<list<array{html: string, empty: bool, span: int}>> $rows The rows.
	 *
	 * @return list<list<array{html: string, empty: bool, span: int}>>
	 */
	private static function trim_rows( array $rows ): array {
		while ( array() !== $rows && array() === array_filter( end( $rows ), static fn ( array $cell ): bool => ! $cell['empty'] ) ) {
			array_pop( $rows );
		}

		// The number of columns which contain something, counting merged cells.
		$width = 0;

		foreach ( $rows as $cells ) {
			$column = 0;

			foreach ( $cells as $cell ) {
				$column += $cell['span'];

				if ( ! $cell['empty'] ) {
					$width = max( $width, $column );
				}
			}
		}

		return array_map(
			static function ( array $cells ) use ( $width ): array {
				$column = 0;
				$kept   = array();

				foreach ( $cells as $cell ) {
					if ( $column < $width ) {
						$kept[] = $cell;
					}

					$column += $cell['span'];
				}

				return $kept;
			},
			$rows
		);
	}
}
