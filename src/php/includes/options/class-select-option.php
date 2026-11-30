<?php
/**
 * Contains the Select_Option class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Options;

/**
 * An option with a fixed set of values.
 */
final class Select_Option extends Option {

	/**
	 * Constructs the option.
	 *
	 * @param string                $name The name of the option, without the prefix.
	 * @param string                $default_value The value used when the option is not set.
	 * @param array<string, string> $choices The allowed values and their labels.
	 * @param string                $page The settings page, without the prefix.
	 * @param string                $section The settings section, without the prefix.
	 * @param string                $title The title shown on the settings page.
	 */
	public function __construct(
		string $name,
		string $default_value,
		private array $choices,
		string $page,
		string $section,
		string $title
	) {
		parent::__construct( $name, $default_value, $page, $section, $title );
	}

	/**
	 * Renders the field on the settings page.
	 */
	public function html(): void {
		$current = $this->get();
		echo '<select id="' . esc_attr( $this->name ) . '" name="' . esc_attr( $this->name ) . '">';

		foreach ( $this->choices as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}

		echo '</select>';
	}

	/**
	 * Sanitizes the value submitted on the settings page.
	 *
	 * @param mixed $value The submitted value.
	 */
	public function sanitize( mixed $value ): string {
		return is_string( $value ) && array_key_exists( $value, $this->choices ) ? $value : strval( $this->default_value );
	}

	/**
	 * Returns the value of the option.
	 */
	public function get(): string {
		return $this->sanitize( parent::get() );
	}

	/**
	 * Checks whether a value is one of the allowed values.
	 *
	 * @param string $value The value to check.
	 */
	public function is_valid( string $value ): bool {
		return array_key_exists( $value, $this->choices );
	}
}
