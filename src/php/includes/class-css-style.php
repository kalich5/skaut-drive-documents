<?php
/**
 * Contains the Css_Style class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use DOMDocument;
use DOMElement;

/**
 * Reads the formatting of documents exported from Google Drive from their CSS: bold, italic, underline, alignment and colours.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the DOM classes.
 */
final class Css_Style {

	/**
	 * Reads the formatting of the CSS classes defined by Google in the document.
	 *
	 * @param DOMDocument $dom The document.
	 *
	 * @return array<string, array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string}> The formatting, by class.
	 */
	public static function from_document( DOMDocument $dom ): array {
		$css = '';

		foreach ( $dom->getElementsByTagName( 'style' ) as $style ) {
			$css .= $style->textContent;
		}

		$styles = array();
		preg_match_all( '/\.([A-Za-z0-9_-]+)\s*\{([^}]*)\}/', $css, $matches, PREG_SET_ORDER );

		foreach ( $matches as $match ) {
			$styles[ $match[1] ] = self::parse( $match[2] );
		}

		return $styles;
	}

	/**
	 * Reads the formatting from CSS declarations.
	 *
	 * @param string $css The declarations.
	 *
	 * @return array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string}
	 */
	public static function parse( string $css ): array {
		$align = preg_match( '/text-align\s*:\s*(center|right|justify)/', $css, $match ) ? $match[1] : '';

		return array(
			'bold'       => 1 === preg_match( '/font-weight\s*:\s*(bold|[6-9]00)/', $css ),
			'italic'     => 1 === preg_match( '/font-style\s*:\s*italic/', $css ),
			'underline'  => 1 === preg_match( '/text-decoration[^:]*:[^;]*underline/', $css ),
			'align'      => $align,
			'background' => self::css_color( $css, 'background-color', array( '#ffffff', '#fff', 'white', 'transparent' ) ),
			'color'      => self::css_color( $css, 'color', array( '#000000', '#000', 'black' ) ),
		);
	}

	/**
	 * Returns the formatting of an element, from its classes and its inline style.
	 *
	 * @param DOMElement                                                                                                        $element The element.
	 * @param array<string, array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string}> $styles The formatting of the classes.
	 *
	 * @return array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string}
	 */
	public static function of_element( DOMElement $element, array $styles ): array {
		$result = self::parse( $element->getAttribute( 'style' ) );

		$classes = preg_split( '/\s+/', $element->getAttribute( 'class' ) );

		foreach ( false !== $classes ? $classes : array() as $class ) {
			if ( isset( $styles[ $class ] ) ) {
				$result = self::merge( $result, $styles[ $class ] );
			}
		}

		return $result;
	}

	/**
	 * Returns the colours of a table cell as CSS declarations.
	 *
	 * A cell with a background colour also gets the default black text, so that it stays readable in dark themes.
	 *
	 * @param array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string} $style The formatting.
	 *
	 * @return list<string>
	 */
	public static function color_declarations( array $style ): array {
		$declarations = array();

		if ( '' !== $style['background'] ) {
			$declarations[] = 'background-color:' . $style['background'];
		}

		if ( '' !== $style['color'] || '' !== $style['background'] ) {
			$declarations[] = 'color:' . ( '' !== $style['color'] ? $style['color'] : '#000000' );
		}

		return $declarations;
	}

	/**
	 * Reads a colour from CSS declarations, unless it is the default colour.
	 *
	 * @param string       $css The declarations.
	 * @param string       $property The property, e.g. `color`.
	 * @param list<string> $defaults The default values, which are ignored.
	 */
	private static function css_color( string $css, string $property, array $defaults ): string {
		if ( 1 !== preg_match( '/(?:^|[;{\s])' . preg_quote( $property, '/' ) . '\s*:\s*(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,\s%]+\)|[a-z]+)/', $css, $match ) ) {
			return '';
		}

		$color = strtolower( $match[1] );

		return in_array( $color, $defaults, true ) ? '' : $color;
	}

	/**
	 * Merges two formattings. The first one takes precedence.
	 *
	 * @param array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string} $first The first formatting.
	 * @param array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string} $second The second formatting.
	 *
	 * @return array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string}
	 */
	private static function merge( array $first, array $second ): array {
		foreach ( $first as $key => $value ) {
			if ( false === $value || '' === $value ) {
				$first[ $key ] = $second[ $key ];
			}
		}

		return $first;
	}
}
