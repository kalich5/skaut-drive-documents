<?php
/**
 * Contains the Access class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

/**
 * Who can see a block: everybody, or only logged-in users.
 *
 * A block for logged-in users shows its files through the plugin (see `File_Proxy`), so they don't need to be shared publicly in Google Drive.
 */
final class Access {

	public const PUBLIC = 'public';

	public const LOGGED_IN = 'logged-in';

	/**
	 * Returns the visibility of a block.
	 *
	 * @param array<string, mixed> $attributes The block attributes.
	 */
	public static function visibility( array $attributes ): string {
		return self::LOGGED_IN === Markup::string_attribute( $attributes, 'visibility' ) ? self::LOGGED_IN : self::PUBLIC;
	}

	/**
	 * Returns whether the current user can see a block with a visibility.
	 *
	 * @param string $visibility The visibility.
	 */
	public static function allowed( string $visibility ): bool {
		return self::LOGGED_IN !== $visibility || self::is_member();
	}

	/**
	 * Returns whether the current user is logged in and, in a multisite network, a member of the current site.
	 *
	 * Users of a network are logged in on every site of it, but a block for logged-in users is only meant for the users of its own site. Super admins can see everything.
	 */
	public static function is_member(): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		return ! is_multisite() || is_user_member_of_blog() || is_super_admin();
	}

	/**
	 * Returns the message shown in place of a block for logged-in users.
	 */
	public static function login_message(): string {
		if ( is_user_logged_in() ) {
			return '<p ' . get_block_wrapper_attributes( array( 'class' => 'sgdd-login' ) ) . '>' .
				esc_html__( 'This content is only for the users of this website.', 'skaut-drive-documents' ) . '</p>';
		}

		return '<p ' . get_block_wrapper_attributes( array( 'class' => 'sgdd-login' ) ) . '>' .
			esc_html__( 'This content is only for logged-in users.', 'skaut-drive-documents' ) . ' ' .
			'<a href="' . esc_url( wp_login_url( self::current_url() ) ) . '">' . esc_html__( 'Log in', 'skaut-drive-documents' ) . '</a></p>';
	}

	/**
	 * Returns the URL of the current page, to come back to after logging in.
	 */
	private static function current_url(): string {
		$permalink = get_permalink();

		return false !== $permalink ? $permalink : home_url( '/' );
	}
}
