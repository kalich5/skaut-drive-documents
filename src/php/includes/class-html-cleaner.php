<?php
/**
 * Contains the Html_Cleaner class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Converts HTML exported from Google Drive to clean HTML, which takes the styles of the website.
 *
 * Only the structure and basic formatting are kept: headings, paragraphs, lists, tables, links, images, bold, italic, underline and alignment. Fonts, colours and sizes come from the theme.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the DOM classes.
 */
abstract class Html_Cleaner {

	/**
	 * The elements which are kept, with the name they are converted to.
	 *
	 * @var array<string, string>
	 */
	private const ELEMENTS = array(
		'h1'         => 'h2',
		'h2'         => 'h3',
		'h3'         => 'h4',
		'h4'         => 'h5',
		'h5'         => 'h6',
		'h6'         => 'h6',
		'p'          => 'p',
		'ul'         => 'ul',
		'ol'         => 'ol',
		'li'         => 'li',
		'table'      => 'table',
		'thead'      => 'thead',
		'tbody'      => 'tbody',
		'tr'         => 'tr',
		'td'         => 'td',
		'th'         => 'th',
		'a'          => 'a',
		'img'        => 'img',
		'br'         => 'br',
		'hr'         => 'hr',
		'b'          => 'strong',
		'strong'     => 'strong',
		'i'          => 'em',
		'em'         => 'em',
		'u'          => 'u',
		'sup'        => 'sup',
		'sub'        => 'sub',
		'blockquote' => 'blockquote',
	);

	/**
	 * Loads HTML into a DOM document.
	 *
	 * @param string $html The HTML.
	 */
	protected static function load( string $html ): ?DOMDocument {
		if ( '' === trim( $html ) ) {
			return null;
		}

		$dom      = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		// The XML declaration makes libxml read the document as UTF-8.
		$loaded = $dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		return $loaded ? $dom : null;
	}

	/**
	 * Reads the formatting of the CSS classes defined by Google in the document.
	 *
	 * @param DOMDocument $dom The document.
	 *
	 * @return array<string, array{bold: bool, italic: bool, underline: bool, align: string}> The formatting, by class.
	 */
	protected static function class_styles( DOMDocument $dom ): array {
		$css = '';

		foreach ( $dom->getElementsByTagName( 'style' ) as $style ) {
			$css .= $style->textContent;
		}

		$styles = array();
		preg_match_all( '/\.([A-Za-z0-9_-]+)\s*\{([^}]*)\}/', $css, $matches, PREG_SET_ORDER );

		foreach ( $matches as $match ) {
			$styles[ $match[1] ] = self::parse_style( $match[2] );
		}

		return $styles;
	}

	/**
	 * Reads the formatting from CSS declarations.
	 *
	 * @param string $css The declarations.
	 *
	 * @return array{bold: bool, italic: bool, underline: bool, align: string}
	 */
	protected static function parse_style( string $css ): array {
		$align = preg_match( '/text-align\s*:\s*(center|right|justify)/', $css, $match ) ? $match[1] : '';

		return array(
			'bold'      => 1 === preg_match( '/font-weight\s*:\s*(bold|[6-9]00)/', $css ),
			'italic'    => 1 === preg_match( '/font-style\s*:\s*italic/', $css ),
			'underline' => 1 === preg_match( '/text-decoration[^:]*:[^;]*underline/', $css ),
			'align'     => $align,
		);
	}

	/**
	 * Returns the formatting of an element, from its classes and its inline style.
	 *
	 * @param DOMElement                                                                     $element The element.
	 * @param array<string, array{bold: bool, italic: bool, underline: bool, align: string}> $styles The formatting of the classes.
	 *
	 * @return array{bold: bool, italic: bool, underline: bool, align: string}
	 */
	protected static function element_style( DOMElement $element, array $styles ): array {
		$result = self::parse_style( $element->getAttribute( 'style' ) );

		$classes = preg_split( '/\s+/', $element->getAttribute( 'class' ) );

		foreach ( false !== $classes ? $classes : array() as $class ) {
			if ( ! isset( $styles[ $class ] ) ) {
				continue;
			}

			$result['bold']      = $result['bold'] || $styles[ $class ]['bold'];
			$result['italic']    = $result['italic'] || $styles[ $class ]['italic'];
			$result['underline'] = $result['underline'] || $styles[ $class ]['underline'];
			$result['align']     = '' !== $result['align'] ? $result['align'] : $styles[ $class ]['align'];
		}

		return $result;
	}

	/**
	 * Converts a node of a document and its children.
	 *
	 * @param DOMNode                                                                        $node The node.
	 * @param array<string, array{bold: bool, italic: bool, underline: bool, align: string}> $styles The formatting of the classes.
	 */
	protected static function convert( DOMNode $node, array $styles ): string {
		if ( XML_TEXT_NODE === $node->nodeType ) {
			return esc_html( strval( $node->textContent ) );
		}

		if ( ! $node instanceof DOMElement || in_array( $node->nodeName, array( 'style', 'script', 'head', 'title', 'meta' ), true ) ) {
			return '';
		}

		$children = '';

		foreach ( $node->childNodes as $child ) {
			$children .= self::convert( $child, $styles );
		}

		$style = self::element_style( $node, $styles );

		if ( ! isset( self::ELEMENTS[ $node->nodeName ] ) ) {
			// Spans and other inline elements only carry formatting.
			return self::format( $children, $style );
		}

		return self::element( $node, self::ELEMENTS[ $node->nodeName ], $children, $style );
	}

	/**
	 * Wraps content in the tags of its formatting.
	 *
	 * @param string                                                          $content The content.
	 * @param array{bold: bool, italic: bool, underline: bool, align: string} $style The formatting.
	 */
	protected static function format( string $content, array $style ): string {
		if ( '' === trim( $content ) ) {
			return $content;
		}

		if ( $style['underline'] ) {
			$content = '<u>' . $content . '</u>';
		}

		if ( $style['italic'] ) {
			$content = '<em>' . $content . '</em>';
		}

		if ( $style['bold'] ) {
			$content = '<strong>' . $content . '</strong>';
		}

		return $content;
	}

	/**
	 * Creates a clean element.
	 *
	 * @param DOMElement                                                      $node The original element.
	 * @param string                                                          $name The name of the new element.
	 * @param string                                                          $children The converted content.
	 * @param array{bold: bool, italic: bool, underline: bool, align: string} $style The formatting.
	 */
	protected static function element( DOMElement $node, string $name, string $children, array $style ): string {
		$attributes = '';

		if ( '' !== $style['align'] && in_array( $name, array( 'p', 'h2', 'h3', 'h4', 'h5', 'h6', 'td', 'th', 'li' ), true ) ) {
			$attributes .= ' style="text-align:' . esc_attr( $style['align'] ) . '"';
		}

		if ( in_array( $name, array( 'td', 'th' ), true ) ) {
			$attributes .= self::span_attributes( $node );
		}

		if ( in_array( $name, array( 'ul', 'ol' ), true ) ) {
			$attributes .= self::list_attributes( $node );
		}

		if ( 'p' === $name && str_contains( ' ' . $node->getAttribute( 'class' ) . ' ', ' title ' ) ) {
			$name = 'h2';
		}

		return match ( $name ) {
			'a'          => '<a href="' . esc_url( self::unwrap_link( $node->getAttribute( 'href' ) ) ) . '">' . $children . '</a>',
			'img'        => '<img src="' . esc_url( $node->getAttribute( 'src' ) ) . '" alt="' . esc_attr( $node->getAttribute( 'alt' ) ) . '" loading="lazy">',
			'br', 'hr'   => '<' . $name . '>',
			default      => '<' . $name . $attributes . '>' . $children . '</' . $name . '>',
		};
	}

	/**
	 * Returns the attributes of a merged table cell.
	 *
	 * @param DOMElement $cell The cell.
	 */
	protected static function span_attributes( DOMElement $cell ): string {
		$attributes = '';

		foreach ( array( 'colspan', 'rowspan' ) as $name ) {
			$value = intval( $cell->getAttribute( $name ) );

			if ( $value > 1 ) {
				$attributes .= ' ' . $name . '="' . $value . '"';
			}
		}

		return $attributes;
	}

	/**
	 * Returns the attributes of a list: its start and its nesting level.
	 *
	 * Google Docs doesn't nest lists, but marks the level in the class name, e.g. `lst-kix_abc-1`.
	 *
	 * @param DOMElement $list The list.
	 */
	protected static function list_attributes( DOMElement $list ): string {
		$attributes = '';
		$start      = intval( $list->getAttribute( 'start' ) );

		if ( $start > 1 ) {
			$attributes .= ' start="' . $start . '"';
		}

		if ( 1 === preg_match( '/lst-[A-Za-z0-9_]+-(\d+)/', $list->getAttribute( 'class' ), $match ) && intval( $match[1] ) > 0 ) {
			$attributes .= ' style="margin-left:' . ( 1.5 * intval( $match[1] ) ) . 'em"';
		}

		return $attributes;
	}

	/**
	 * Removes the redirect through google.com which Google adds to every link.
	 *
	 * @param string $href The link.
	 */
	protected static function unwrap_link( string $href ): string {
		$url = wp_parse_url( $href );

		if ( is_array( $url ) && isset( $url['host'], $url['path'], $url['query'] ) && 'www.google.com' === $url['host'] && '/url' === $url['path'] ) {
			parse_str( $url['query'], $query );

			if ( isset( $query['q'] ) && is_string( $query['q'] ) ) {
				return $query['q'];
			}
		}

		return $href;
	}
}
