<?php
/**
 * Contains the Document_Content class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

/**
 * Converts a Google Docs document exported as HTML to clean HTML.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the DOM classes.
 */
final class Document_Content extends Html_Cleaner {

	/**
	 * Converts a Google Docs document exported as HTML.
	 *
	 * The headings are shifted by one level, as the page title is the only `h1` of a page.
	 *
	 * @param string $html The exported HTML.
	 */
	public static function from_document( string $html ): string {
		$dom = self::load( $html );

		if ( null === $dom ) {
			return '';
		}

		$styles = Css_Style::from_document( $dom );
		$body   = $dom->getElementsByTagName( 'body' )->item( 0 );

		if ( null === $body ) {
			return '';
		}

		$output = '';

		foreach ( $body->childNodes as $child ) {
			$output .= self::convert( $child, $styles );
		}

		return wp_kses_post( self::remove_empty_paragraphs( $output ) );
	}

	/**
	 * Removes the empty paragraphs, which Google uses for spacing.
	 *
	 * @param string $html The HTML.
	 */
	private static function remove_empty_paragraphs( string $html ): string {
		return strval( preg_replace( '~<p(?: style="[^"]*")?>(?:\s|&nbsp;|&#160;|\xC2\xA0)*</p>~u', '', $html ) );
	}
}
