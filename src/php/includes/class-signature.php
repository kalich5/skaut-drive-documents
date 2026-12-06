<?php
/**
 * Contains the Signature class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

/**
 * Signs values which the plugin renders into a page and gets back from the browser.
 *
 * The public endpoints (folder navigation, search, file proxy) only work with a folder or file which a block on the website has shown. The block renders the IDs with a signature, so a visitor can't ask for anything else.
 */
final class Signature {

	/**
	 * Signs a list of values.
	 *
	 * @param string ...$parts The values.
	 */
	public static function sign( string ...$parts ): string {
		// The site ID keeps a signature from one site of a multisite network, which shares the salts, from working on another.
		return hash_hmac( 'sha256', 'sgdd|' . get_current_blog_id() . '|' . implode( '|', $parts ), wp_salt( 'auth' ) );
	}

	/**
	 * Checks a signature of a list of values.
	 *
	 * @param string $signature The signature.
	 * @param string ...$parts The values.
	 */
	public static function verify( string $signature, string ...$parts ): bool {
		return hash_equals( self::sign( ...$parts ), $signature );
	}

	/**
	 * Signs a path of Google Drive IDs together with the visibility of the block.
	 *
	 * @param list<string> $path The path.
	 * @param string       $visibility The visibility of the block, `public` or `logged-in`.
	 */
	public static function sign_path( array $path, string $visibility ): string {
		return self::sign( 'path', implode( '/', $path ), $visibility );
	}

	/**
	 * Checks a signature of a path.
	 *
	 * @param string       $signature The signature.
	 * @param list<string> $path The path.
	 * @param string       $visibility The visibility of the block.
	 */
	public static function verify_path( string $signature, array $path, string $visibility ): bool {
		return self::verify( $signature, 'path', implode( '/', $path ), $visibility );
	}
}
