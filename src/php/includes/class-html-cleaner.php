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
	 * Converts a node of a document and its children.
	 *
	 * @param DOMNode                                                                                                           $node The node.
	 * @param array<string, array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string}> $styles The formatting of the classes.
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

		$style = Css_Style::of_element( $node, $styles );

		if ( ! isset( self::ELEMENTS[ $node->nodeName ] ) ) {
			// Spans and other inline elements only carry formatting.
			return self::format( $children, $style );
		}

		return self::element( $node, self::ELEMENTS[ $node->nodeName ], $children, $style );
	}

	/**
	 * Wraps content in the tags of its formatting.
	 *
	 * @param string                                                                                             $content The content.
	 * @param array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string} $style The formatting.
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
	 * @param DOMElement                                                                                         $node The original element.
	 * @param string                                                                                             $name The name of the new element.
	 * @param string                                                                                             $children The converted content.
	 * @param array{bold: bool, italic: bool, underline: bool, align: string, background: string, color: string} $style The formatting.
	 */
	protected static function element( DOMElement $node, string $name, string $children, array $style ): string {
		$attributes   = '';
		$declarations = array();

		if ( '' !== $style['align'] && in_array( $name, array( 'p', 'h2', 'h3', 'h4', 'h5', 'h6', 'td', 'th', 'li' ), true ) ) {
			$declarations[] = 'text-align:' . $style['align'];
		}

		if ( in_array( $name, array( 'td', 'th' ), true ) ) {
			$declarations = array_merge( $declarations, Css_Style::color_declarations( $style ) );
		}

		if ( array() !== $declarations ) {
			$attributes .= ' style="' . esc_attr( implode( ';', $declarations ) ) . '"';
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
			'img'        => self::image( $node ),
			'br', 'hr'   => '<' . $name . '>',
			default      => '<' . $name . $attributes . '>' . $children . '</' . $name . '>',
		};
	}

	/**
	 * Creates a clean image, or nothing if its source isn't valid.
	 *
	 * Google may embed images as data URIs, which `esc_url()` doesn't allow. Only base64 PNG, JPEG, GIF and WebP images are accepted, not SVG, which can contain scripts.
	 *
	 * @param DOMElement $node The original image.
	 */
	protected static function image( DOMElement $node ): string {
		$src = trim( $node->getAttribute( 'src' ) );

		if ( str_starts_with( strtolower( $src ), 'data:' ) ) {
			$data = strval( preg_replace( '/\s+/', '', $src ) );
			$src  = 1 === preg_match( '#^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/]+={0,2}$#i', $data ) ? $data : '';
		} else {
			$src = esc_url( $src, array( 'http', 'https' ) );
		}

		if ( '' === $src ) {
			return '';
		}

		return '<img src="' . esc_attr( $src ) . '" alt="' . esc_attr( $node->getAttribute( 'alt' ) ) . '" loading="lazy">';
	}

	/**
	 * Removes everything not allowed in post content, keeping the images embedded as data URIs.
	 *
	 * The data protocol is allowed because the links are created with `esc_url()`, which leaves it out, and the images are checked in `image()`.
	 *
	 * @param string $html The HTML.
	 */
	protected static function kses( string $html ): string {
		return wp_kses( $html, 'post', array_merge( wp_allowed_protocols(), array( 'data' ) ) );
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
