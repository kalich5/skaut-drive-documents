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
		$folder_ids = Drive::sanitize_path( $attributes['idsPath'] ?? array() );
		$path       = array_merge( array( Options::$root_path->get_root_id() ), $folder_ids );
		$file_id    = Markup::string_attribute( $attributes, 'fileId' );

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
}
