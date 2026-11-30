<?php
/**
 * Contains the Markup class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

/**
 * Shared pieces of the HTML of the blocks.
 */
final class Markup {

	/**
	 * The short labels of the file type badges, by kind.
	 *
	 * @var array<string, string>
	 */
	private const BADGES = array(
		'folder'     => '',
		'gdoc'       => 'DOC',
		'gsheet'     => 'SHEET',
		'gslides'    => 'SLIDES',
		'gform'      => 'FORM',
		'gdrawing'   => 'DRAW',
		'pdf'        => 'PDF',
		'word'       => 'DOC',
		'excel'      => 'XLS',
		'powerpoint' => 'PPT',
		'image'      => 'IMG',
		'video'      => 'VIDEO',
		'audio'      => 'AUDIO',
		'text'       => 'TXT',
		'archive'    => 'ZIP',
		'file'       => 'FILE',
	);

	/**
	 * Returns the badge showing the type of a file.
	 *
	 * @param string $kind The kind of the file.
	 */
	public static function badge( string $kind ): string {
		$label = self::BADGES[ $kind ] ?? self::BADGES['file'];

		if ( 'folder' === $kind ) {
			$label = '<svg viewBox="0 0 24 24" width="20" height="20" focusable="false"><path fill="currentColor" d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8z"/></svg>';
		} else {
			$label = esc_html( $label );
		}

		return '<span class="sgdd-badge sgdd-kind-' . esc_attr( $kind ) . '" aria-hidden="true">' . $label . '</span>';
	}

	/**
	 * Returns an action button.
	 *
	 * @param string $url The URL.
	 * @param string $label The label.
	 * @param string $icon The icon: `open`, `download` or `edit`.
	 * @param bool   $download Whether the link downloads the file.
	 */
	public static function button( string $url, string $label, string $icon, bool $download = false ): string {
		$paths = array(
			'open'     => 'M14 3h7v7h-2V6.4l-9.3 9.3-1.4-1.4L17.6 5H14V3zM5 5h6v2H5v12h12v-6h2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z',
			'download' => 'M11 3h2v9.2l3.3-3.3 1.4 1.4L12 16 6.3 10.3l1.4-1.4L11 12.2V3zM4 18h16v2H4v-2z',
			'edit'     => 'M15.6 3.6a2 2 0 0 1 2.8 0l2 2a2 2 0 0 1 0 2.8L9 19.8 3 21l1.2-6L15.6 3.6zM14.2 7.8 6 16l-.6 2.6L8 18l8.2-8.2-2-2z',
		);

		return sprintf(
			'<a class="sgdd-button sgdd-button--%1$s" href="%2$s" target="_blank" rel="noopener noreferrer"%3$s><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="%4$s"/></svg><span>%5$s</span></a>',
			esc_attr( $icon ),
			esc_url( $url ),
			$download ? ' download' : '',
			esc_attr( $paths[ $icon ] ?? $paths['open'] ),
			esc_html( $label )
		);
	}

	/**
	 * Returns an error message, shown only to users who can edit the content. Visitors see nothing.
	 *
	 * @param string $message The message.
	 */
	public static function error( string $message ): string {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}

		return '<div class="sgdd-error" role="alert"><strong>' . esc_html__( 'Drive Documents:', 'skaut-drive-documents' ) . '</strong> ' . esc_html( $message ) . '</div>';
	}

	/**
	 * Converts a dimension to a CSS length. A number without a unit is in pixels.
	 *
	 * @param mixed  $value The value.
	 * @param string $fallback The value used when the value is not a valid length.
	 */
	public static function css_length( mixed $value, string $fallback ): string {
		$value = is_scalar( $value ) ? trim( strval( $value ) ) : '';

		if ( 1 === preg_match( '/^\d+(\.\d+)?$/', $value ) ) {
			return $value . 'px';
		}

		if ( 1 === preg_match( '/^\d+(\.\d+)?(px|em|rem|vh|svh|dvh|lvh|%)$/', $value ) ) {
			return $value;
		}

		return $fallback;
	}

	/**
	 * Returns a string attribute of a block.
	 *
	 * @param array<string, mixed> $attributes The attributes.
	 * @param string               $name The name of the attribute.
	 * @param string               $fallback The value used when the attribute is not set.
	 */
	public static function string_attribute( array $attributes, string $name, string $fallback = '' ): string {
		return isset( $attributes[ $name ] ) && is_string( $attributes[ $name ] ) && '' !== $attributes[ $name ] ? $attributes[ $name ] : $fallback;
	}

	/**
	 * Returns a boolean attribute of a block.
	 *
	 * @param array<string, mixed> $attributes The attributes.
	 * @param string               $name The name of the attribute.
	 * @param bool                 $fallback The value used when the attribute is not set.
	 */
	public static function bool_attribute( array $attributes, string $name, bool $fallback ): bool {
		return isset( $attributes[ $name ] ) && is_bool( $attributes[ $name ] ) ? $attributes[ $name ] : $fallback;
	}
}
