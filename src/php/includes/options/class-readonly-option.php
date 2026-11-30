<?php
/**
 * Contains the Readonly_Option class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Options;

/**
 * A value shown on the settings page for the user to copy, which is not stored.
 */
final class Readonly_Option {

	/**
	 * Constructs the option.
	 *
	 * @param string $name The name of the field, without the prefix.
	 * @param string $value The value to show.
	 * @param string $page The settings page, without the prefix.
	 * @param string $section The settings section, without the prefix.
	 * @param string $title The title shown on the settings page.
	 */
	public function __construct(
		private string $name,
		private string $value,
		private string $page,
		private string $section,
		private string $title
	) {}

	/**
	 * Adds the field to the settings page.
	 */
	public function add_field(): void {
		add_settings_field(
			'sgdd_' . $this->name,
			$this->title,
			array( $this, 'html' ),
			'sgdd_' . $this->page,
			'sgdd_' . $this->section,
			array( 'label_for' => 'sgdd_' . $this->name )
		);
	}

	/**
	 * Renders the field.
	 */
	public function html(): void {
		echo '<input type="text" id="' . esc_attr( 'sgdd_' . $this->name ) . '" value="' . esc_attr( $this->value ) . '" readonly class="regular-text code" onfocus="this.select()">';
	}

	/**
	 * Returns the value.
	 */
	public function get(): string {
		return $this->value;
	}
}
