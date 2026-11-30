<?php
/**
 * Contains the Text_Option class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Options;

/**
 * A string option.
 */
class Text_Option extends Option {

	/**
	 * Whether the field is shown as read-only.
	 *
	 * @var bool
	 */
	private bool $is_readonly = false;

	/**
	 * Registers the option and adds its field to the settings page.
	 *
	 * @param bool $is_readonly Whether the field is shown as read-only.
	 */
	public function add_field( bool $is_readonly = false ): void {
		$this->is_readonly = $is_readonly;
		parent::add_field();
	}

	/**
	 * Renders the field on the settings page.
	 */
	public function html(): void {
		printf(
			'<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text code"%3$s>',
			esc_attr( $this->name ),
			esc_attr( $this->get() ),
			$this->is_readonly ? ' readonly' : ''
		);
		$this->description_html();
	}

	/**
	 * Sanitizes the value submitted on the settings page.
	 *
	 * @param mixed $value The submitted value.
	 */
	public function sanitize( mixed $value ): string {
		return is_string( $value ) ? sanitize_text_field( $value ) : strval( $this->default_value );
	}

	/**
	 * Returns the value of the option.
	 */
	public function get(): string {
		$value = parent::get();

		return is_string( $value ) ? $value : strval( $this->default_value );
	}
}
