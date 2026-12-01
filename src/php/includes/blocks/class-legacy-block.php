<?php
/**
 * Contains the Legacy_Block class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Drive;
use Sgdd\Options;

/**
 * Renders the block of version 1 of the plugin, so that existing content keeps working.
 *
 * The block can't be inserted any more. In the editor, it offers a conversion to the new blocks.
 */
final class Legacy_Block {

	/**
	 * Renders the block.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 */
	public static function render( array $attributes ): string {
		$path    = self::path( Drive::sanitize_path( $attributes['idsPath'] ?? array() ) );
		$file_id = Markup::string_attribute( $attributes, 'fileId' );

		if ( '' !== $file_id && ! isset( $attributes['folderType'] ) ) {
			$width = Markup::css_length( $attributes['embedWidth'] ?? '', '' );

			return Document_Block::render(
				array(
					'fileId'     => $file_id,
					'fileName'   => '',
					'mimeType'   => '',
					'mode'       => 'preview',
					'height'     => $attributes['embedHeight'] ?? '',
					'showHeader' => false,
				),
				'' !== $width ? array( 'style' => 'width:' . $width ) : array()
			);
		}

		$width = Markup::css_length( $attributes['listWidth'] ?? '', '' );

		return Folder_Block::render(
			array(
				'path'     => $path,
				'layout'   => Markup::string_attribute( $attributes, 'folderType' ),
				'orderBy'  => Markup::string_attribute( $attributes, 'orderBy' ),
				'columns'  => $attributes['gridCols'] ?? 3,
				'openMode' => 'drive',
			),
			'' !== $width ? array( 'style' => 'width:' . $width ) : array()
		);
	}

	/**
	 * Converts a path of version 1 to a path starting with the root folder.
	 *
	 * In version 1, the path starts below the root folder. When the root folder has been moved deeper since then, the saved path may contain it, e.g. `['web', 'sub']` for the root folder `web`, so everything up to the root folder is left out.
	 *
	 * @param list<string> $folder_ids The folder IDs saved by version 1.
	 *
	 * @return list<string> The path, starting with the root folder.
	 */
	public static function path( array $folder_ids ): array {
		$root  = Options::$root_path->get_root_id();
		$index = array_search( $root, $folder_ids, true );

		if ( false !== $index ) {
			$folder_ids = array_slice( $folder_ids, $index + 1 );
		}

		return array_merge( array( $root ), $folder_ids );
	}
}
