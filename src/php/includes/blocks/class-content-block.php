<?php
/**
 * Contains the Content_Block class.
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
 * Renders the Drive document content block: a Google Docs document or a Google Sheets spreadsheet shown directly in the page, read-only.
 *
 * The content is loaded through the Drive API, so the file doesn't need to be shared publicly. Other kinds of files are shown as an embedded preview.
 */
final class Content_Block {

	/**
	 * Renders the block.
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

		$mime  = Markup::string_attribute( $attributes, 'mimeType' );
		$kind  = Drive_File::kind_of( $mime );
		$links = new Links( $id, $kind, $mime, $visibility );

		try {
			$html = in_array( $kind, array( 'gdoc', 'gsheet' ), true ) ? self::content( $id, $kind, $attributes ) : self::preview( $links, $attributes );
		} catch ( Sgdd_Exception $e ) {
			return Markup::error( $e->getMessage() );
		}

		$name = Markup::string_attribute( $attributes, 'fileName' );

		if ( '' !== $name && Markup::bool_attribute( $attributes, 'showTitle', false ) ) {
			$html = '<h2 class="sgdd-content__title">' . esc_html( $name ) . '</h2>' . $html;
		}

		if ( Markup::bool_attribute( $attributes, 'showSource', false ) ) {
			$label = $links->proxied() ? __( 'Open', 'skaut-drive-documents' ) : __( 'Open in Google Drive', 'skaut-drive-documents' );
			$html .= '<p class="sgdd-content__source"><a href="' . esc_url( $links->open() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a></p>';
		}

		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'sgdd-content sgdd-kind-' . $kind ) ) . '>' . $html . '</div>';
	}

	/**
	 * Renders a Google Doc or Sheet as HTML.
	 *
	 * @param string               $id The ID of the file.
	 * @param string               $kind The kind of the file, `gdoc` or `gsheet`.
	 * @param array<string, mixed> $attributes The block attributes.
	 *
	 * @throws Sgdd_Exception An error.
	 */
	private static function content( string $id, string $kind, array $attributes ): string {
		Drive::check_path( Drive::sanitize_path( $attributes['path'] ?? array() ) );
		$parts = Drive::content( $id, $kind );

		return 'gsheet' === $kind ? self::sheets( $parts, $attributes ) : '<div class="sgdd-content__document">' . ( $parts[0]['html'] ?? '' ) . '</div>';
	}

	/**
	 * Renders the embedded preview of a file other than a Google Doc or Sheet, or a link if it can't be previewed.
	 *
	 * @param Links                $links The links of the file.
	 * @param array<string, mixed> $attributes The block attributes.
	 */
	private static function preview( Links $links, array $attributes ): string {
		$name    = Markup::string_attribute( $attributes, 'fileName', __( 'Document', 'skaut-drive-documents' ) );
		$preview = $links->preview();

		if ( null === $preview ) {
			return '<p>' . Markup::button( $links->open(), $name, 'open' ) . '</p>';
		}

		$height = Markup::css_length( $attributes['maxHeight'] ?? '', Markup::css_length( Options::$embed_height->get(), '640px' ) );

		return '<div class="sgdd-doc__frame" style="height:' . esc_attr( $height ) . '"><iframe src="' . esc_url( $preview ) . '" title="' . esc_attr( $name ) . '" loading="lazy" allowfullscreen></iframe></div>';
	}

	/**
	 * Renders the sheets of a spreadsheet.
	 *
	 * @param list<array{name: string, html: string}> $sheets The sheets.
	 * @param array<string, mixed>                    $attributes The block attributes.
	 */
	private static function sheets( array $sheets, array $attributes ): string {
		$chosen = Markup::string_attribute( $attributes, 'sheet' );

		if ( '' !== $chosen ) {
			$sheets = array_values( array_filter( $sheets, static fn ( array $sheet ): bool => $sheet['name'] === $chosen ) );
		}

		$options = array(
			'header' => Markup::bool_attribute( $attributes, 'headerRow', true ),
			'colors' => Markup::bool_attribute( $attributes, 'keepColors', true ),
			'names'  => count( $sheets ) > 1 && Markup::bool_attribute( $attributes, 'showSheetNames', true ),
			'height' => Markup::css_length( $attributes['maxHeight'] ?? '', '' ),
		);
		$html    = '';

		foreach ( $sheets as $sheet ) {
			$html .= self::sheet( $sheet, $options );
		}

		if ( '' === $html ) {
			return '<p class="sgdd-content__empty">' . esc_html__( 'The spreadsheet is empty.', 'skaut-drive-documents' ) . '</p>';
		}

		return $html;
	}

	/**
	 * Renders one sheet of a spreadsheet.
	 *
	 * @param array{name: string, html: string}                              $sheet The sheet.
	 * @param array{header: bool, colors: bool, names: bool, height: string} $options The display options.
	 */
	private static function sheet( array $sheet, array $options ): string {
		if ( '' === $sheet['html'] ) {
			return '';
		}

		$html  = $options['names'] ? '<h3 class="sgdd-content__sheet-name">' . esc_html( $sheet['name'] ) . '</h3>' : '';
		$table = $options['colors'] ? $sheet['html'] : self::remove_colors( $sheet['html'] );
		$table = $options['header'] ? self::header_row( $table ) : $table;
		$style = '' !== $options['height'] ? ' style="max-height:' . esc_attr( $options['height'] ) . '"' : '';

		return $html . '<div class="sgdd-content__table' . ( $options['colors'] ? ' sgdd-content__table--colors' : '' ) . '" tabindex="0"' . $style . '>' . $table . '</div>';
	}

	/**
	 * Removes the colours of the cells, so that the table takes the colours of the website.
	 *
	 * @param string $table The table.
	 */
	private static function remove_colors( string $table ): string {
		$table = strval( preg_replace( '/(?<=["; ])(?:background-color|color):[^;"]*;?/', '', $table ) );

		return str_replace( array( ' style=""', ';"' ), array( '', '"' ), $table );
	}

	/**
	 * Turns the first row of a table into its header.
	 *
	 * @param string $table The table, as created by `Spreadsheet_Content::from_sheet()`.
	 */
	private static function header_row( string $table ): string {
		return strval(
			preg_replace_callback(
				'#<table><tbody><tr>(.*?)</tr>#s',
				static fn ( array $match ): string => '<table><thead><tr>' . preg_replace( '#<(/?)td\b#', '<$1th', $match[1] ) . '</tr></thead><tbody>',
				$table,
				1
			)
		);
	}
}
