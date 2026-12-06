<?php
/**
 * Contains the Recent_Block class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Drive;
use Sgdd\Drive_Search;
use Sgdd\Exceptions\Sgdd_Exception;
use Sgdd\Options;

/**
 * Renders the recently changed documents block: the files changed lately in a folder and its subfolders.
 */
final class Recent_Block {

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

		$path  = Drive::sanitize_path( $attributes['path'] ?? array() );
		$path  = array() === $path ? array( Options::$root_path->get_root_id() ) : $path;
		$days  = self::number( $attributes['days'] ?? 30, 1, 365 );
		$count = self::number( $attributes['count'] ?? 10, 1, 50 );

		try {
			Drive::check_path( $path );
			$files = Drive_Search::recent( Drive::last( $path ), $days, $count );
		} catch ( Sgdd_Exception $e ) {
			return Markup::error( $e->getMessage() );
		}

		$html  = '';
		$title = Markup::string_attribute( $attributes, 'title' );

		if ( '' !== $title ) {
			$html .= '<h3 class="sgdd-folder__title">' . esc_html( $title ) . '</h3>';
		}

		/* translators: %d: A number of days */
		$empty = sprintf( _n( 'Nothing has changed in the last %d day.', 'Nothing has changed in the last %d days.', $days, 'skaut-drive-documents' ), $days );
		$html .= File_List::render( $files, $options, $empty );

		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'sgdd-recent sgdd-folder sgdd-folder--' . $options->layout ) ) . '>' . $html . '</div>';
	}

	/**
	 * Returns a number attribute within limits.
	 *
	 * @param mixed $value The value.
	 * @param int   $min The minimum.
	 * @param int   $max The maximum.
	 */
	public static function number( mixed $value, int $min, int $max ): int {
		return is_numeric( $value ) ? max( $min, min( $max, intval( $value ) ) ) : $min;
	}
}
