<?php
/**
 * Contains the Root_Path_Option class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Options;

/**
 * The path to the root folder of the plugin, as a list of Google Drive IDs.
 *
 * The first item is either `root` (My Drive) or the ID of a shared drive. The plugin never touches anything outside the root folder.
 */
final class Root_Path_Option extends Option {

	/**
	 * Renders the hidden field holding the value. The value is chosen using the root selection UI.
	 */
	public function html(): void {
		echo '<input type="hidden" id="' . esc_attr( $this->name ) . '" name="' . esc_attr( $this->name ) . '" value="' . esc_attr( (string) wp_json_encode( $this->get() ) ) . '">';
	}

	/**
	 * Sanitizes the submitted value, which is a JSON-encoded array of IDs.
	 *
	 * @param mixed $value The submitted value.
	 *
	 * @return list<string>
	 */
	public function sanitize( mixed $value ): array {
		if ( is_string( $value ) ) {
			$value = json_decode( $value, true );
		}

		$path = self::sanitize_path( $value );

		return array() === $path ? $this->default_path() : $path;
	}

	/**
	 * Returns the root path.
	 *
	 * @return list<string>
	 */
	public function get(): array {
		$path = self::sanitize_path( parent::get() );

		return array() === $path ? $this->default_path() : $path;
	}

	/**
	 * Returns the ID of the root folder.
	 */
	public function get_root_id(): string {
		$path = $this->get();

		return $path[ count( $path ) - 1 ] ?? 'root';
	}

	/**
	 * Returns the drive of the root folder: `root` for My Drive or the ID of a shared drive.
	 */
	public function get_drive_id(): string {
		return $this->get()[0] ?? 'root';
	}

	/**
	 * Sanitizes a path of Google Drive IDs.
	 *
	 * @param mixed $value The value to sanitize.
	 *
	 * @return list<string>
	 */
	public static function sanitize_path( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$path = array();

		foreach ( $value as $id ) {
			if ( is_string( $id ) && 1 === preg_match( '/^[A-Za-z0-9_-]+$/', $id ) ) {
				$path[] = $id;
			}
		}

		return $path;
	}

	/**
	 * Returns the default path.
	 *
	 * @return list<string>
	 */
	private function default_path(): array {
		return self::sanitize_path( $this->default_value );
	}
}
