<?php
/**
 * Contains the Option class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Options;

/**
 * An option of the plugin, stored in the WordPress options table and editable on a settings page.
 */
abstract class Option {

	/**
	 * The name of the option, including the `sgdd_` prefix.
	 *
	 * @var string
	 */
	protected string $name;

	/**
	 * The settings page of the option, including the `sgdd_` prefix.
	 *
	 * @var string
	 */
	protected string $page;

	/**
	 * The settings section of the option, including the `sgdd_` prefix.
	 *
	 * @var string
	 */
	protected string $section;

	/**
	 * Renders the field on the settings page.
	 */
	abstract public function html(): void;

	/**
	 * Sanitizes the value submitted on the settings page.
	 *
	 * @param mixed $value The submitted value.
	 *
	 * @return mixed The sanitized value.
	 */
	abstract public function sanitize( mixed $value ): mixed;

	/**
	 * Constructs the option.
	 *
	 * @param string $name The name of the option, without the prefix.
	 * @param mixed  $default_value The value used when the option is not set.
	 * @param string $page The settings page, without the prefix.
	 * @param string $section The settings section, without the prefix.
	 * @param string $title The title shown on the settings page.
	 * @param string $description A description shown under the field.
	 */
	public function __construct(
		string $name,
		protected mixed $default_value,
		string $page,
		string $section,
		protected string $title,
		protected string $description = ''
	) {
		$this->name    = 'sgdd_' . $name;
		$this->page    = 'sgdd_' . $page;
		$this->section = 'sgdd_' . $section;
	}

	/**
	 * Registers the option with WordPress.
	 */
	public function register(): void {
		register_setting(
			$this->page,
			$this->name,
			array(
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->default_value,
			)
		);
	}

	/**
	 * Registers the option and adds its field to the settings page.
	 */
	public function add_field(): void {
		$this->register();
		add_settings_field(
			$this->name,
			$this->title,
			array( $this, 'html' ),
			$this->page,
			$this->section,
			array( 'label_for' => $this->name )
		);
	}

	/**
	 * Returns the value of the option.
	 */
	public function get(): mixed {
		return get_option( $this->name, $this->default_value );
	}

	/**
	 * Returns the name of the option, including the prefix.
	 */
	public function get_name(): string {
		return $this->name;
	}

	/**
	 * Renders the description of the field.
	 */
	protected function description_html(): void {
		if ( '' !== $this->description ) {
			echo '<p class="description">' . esc_html( $this->description ) . '</p>';
		}
	}
}
