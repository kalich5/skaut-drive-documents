<?php
/**
 * Contains the List_Options class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Options;

/**
 * How a list of files is shown: by the folder, search and recent changes blocks.
 */
final class List_Options {

	/**
	 * Constructs the options.
	 *
	 * @param string $layout `list` or `grid`.
	 * @param int    $columns The number of columns of the grid.
	 * @param bool   $preview Whether clicking a file shows a preview on the page.
	 * @param bool   $show_date Whether to show the date of the last change.
	 * @param bool   $show_size Whether to show the file size.
	 * @param bool   $show_download Whether to show download buttons.
	 * @param bool   $navigate Whether subfolders open in the block instead of in Google Drive.
	 * @param string $visibility The visibility of the block.
	 */
	public function __construct(
		public readonly string $layout = 'list',
		public readonly int $columns = 3,
		public readonly bool $preview = true,
		public readonly bool $show_date = true,
		public readonly bool $show_size = true,
		public readonly bool $show_download = true,
		public readonly bool $navigate = false,
		public readonly string $visibility = Access::PUBLIC
	) {}

	/**
	 * Creates the options from block attributes, or from the same values sent back by the folder navigation.
	 *
	 * @param array<string, mixed> $attributes The attributes.
	 */
	public static function from_attributes( array $attributes ): self {
		$layout  = Markup::string_attribute( $attributes, 'layout' );
		$columns = $attributes['columns'] ?? 3;

		return new self(
			Options::$folder_layout->is_valid( $layout ) ? $layout : Options::$folder_layout->get(),
			is_numeric( $columns ) ? max( 1, min( 8, intval( $columns ) ) ) : 3,
			'drive' !== Markup::string_attribute( $attributes, 'openMode', 'preview' ),
			Markup::bool_attribute( $attributes, 'showDate', true ),
			Markup::bool_attribute( $attributes, 'showSize', true ),
			Markup::bool_attribute( $attributes, 'showDownload', true ),
			Markup::bool_attribute( $attributes, 'navigateSubfolders', true ),
			Access::visibility( $attributes )
		);
	}

	/**
	 * Returns the options as block attributes, to be sent back by the folder navigation.
	 *
	 * @return array<string, mixed>
	 */
	public function to_attributes(): array {
		return array(
			'layout'             => $this->layout,
			'columns'            => $this->columns,
			'openMode'           => $this->preview ? 'preview' : 'drive',
			'showDate'           => $this->show_date,
			'showSize'           => $this->show_size,
			'showDownload'       => $this->show_download,
			'navigateSubfolders' => $this->navigate,
			'visibility'         => $this->visibility,
		);
	}
}
