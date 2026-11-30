<?php
/**
 * Contains the Integer_Option class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Options;

/**
 * A non-negative integer option.
 */
final class Integer_Option extends Option {

	/**
	 * Renders the field on the settings page.
	 */
	public function html(): void {
		printf(
			'<input type="number" min="0" id="%1$s" name="%1$s" value="%2$d" class="small-text">',
			esc_attr( $this->name ),
			intval( $this->get() )
		);
		$this->description_html();
	}

	/**
	 * Sanitizes the value submitted on the settings page.
	 *
	 * @param mixed $value The submitted value.
	 */
	public function sanitize( mixed $value ): int {
		if ( ! is_numeric( $value ) ) {
			return intval( $this->default_value );
		}

		return max( 0, intval( $value ) );
	}

	/**
	 * Returns the value of the option.
	 */
	public function get(): int {
		$value = parent::get();

		return is_numeric( $value ) ? intval( $value ) : intval( $this->default_value );
	}
}
