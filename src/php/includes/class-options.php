<?php
/**
 * Contains the Options class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use Sgdd\Options\Integer_Option;
use Sgdd\Options\Readonly_Option;
use Sgdd\Options\Root_Path_Option;
use Sgdd\Options\Select_Option;
use Sgdd\Options\Text_Option;

/**
 * A container for all the options of the plugin.
 *
 * The option names are the same as in version 1 of the plugin, so the configuration is kept after an upgrade.
 *
 * phpcs:disable SlevomatCodingStandard.Classes.ForbiddenPublicProperty.ForbiddenPublicProperty
 */
final class Options {

	/**
	 * The authorized domain needed for registering the Google app.
	 *
	 * @var Readonly_Option
	 */
	public static Readonly_Option $authorized_domain;

	/**
	 * The authorized JavaScript origin needed for registering the Google app.
	 *
	 * @var Readonly_Option
	 */
	public static Readonly_Option $authorized_origin;

	/**
	 * The authorized redirect URI needed for registering the Google app.
	 *
	 * @var Readonly_Option
	 */
	public static Readonly_Option $redirect_uri;

	/**
	 * The client ID of the Google app.
	 *
	 * @var Text_Option
	 */
	public static Text_Option $client_id;

	/**
	 * The client secret of the Google app.
	 *
	 * @var Text_Option
	 */
	public static Text_Option $client_secret;

	/**
	 * The path to the root folder. The plugin never touches anything outside it.
	 *
	 * @var Root_Path_Option
	 */
	public static Root_Path_Option $root_path;

	/**
	 * The default height of an embedded document.
	 *
	 * @var Text_Option
	 */
	public static Text_Option $embed_height;

	/**
	 * The default layout of a folder: `list` or `grid`.
	 *
	 * @var Select_Option
	 */
	public static Select_Option $folder_layout;

	/**
	 * The default ordering of the files in a folder.
	 *
	 * @var Select_Option
	 */
	public static Select_Option $order_by;

	/**
	 * How long the content of folders is cached, in minutes.
	 *
	 * @var Integer_Option
	 */
	public static Integer_Option $cache_minutes;

	/**
	 * Initializes all the options.
	 */
	public static function init(): void {
		$url    = wp_parse_url( get_site_url() );
		$host   = is_array( $url ) && isset( $url['host'] ) ? $url['host'] : '';
		$scheme = is_array( $url ) && isset( $url['scheme'] ) ? $url['scheme'] : 'https';
		$port   = is_array( $url ) && isset( $url['port'] ) ? ':' . $url['port'] : '';

		self::$authorized_domain = new Readonly_Option( 'authorized_domain', self::top_private_domain( $host ), 'basic', 'auth', __( 'Authorised domain', 'skaut-drive-documents' ) );
		self::$authorized_origin = new Readonly_Option( 'authorized_origin', $scheme . '://' . $host . $port, 'basic', 'auth', __( 'Authorised JavaScript origin', 'skaut-drive-documents' ) );
		self::$redirect_uri      = new Readonly_Option( 'redirect_uri', esc_url_raw( admin_url( 'admin.php?page=sgdd_basic&action=oauth_redirect' ) ), 'basic', 'auth', __( 'Authorised redirect URI', 'skaut-drive-documents' ) );
		self::$client_id         = new Text_Option( 'client_id', '', 'basic', 'auth', __( 'Client ID', 'skaut-drive-documents' ) );
		self::$client_secret     = new Text_Option( 'client_secret', '', 'basic', 'auth', __( 'Client secret', 'skaut-drive-documents' ) );

		self::$root_path = new Root_Path_Option( 'root_path', array( 'root' ), 'basic', 'root_selection', __( 'Root folder', 'skaut-drive-documents' ) );

		self::$embed_height  = new Text_Option(
			'embed_height',
			'640px',
			'advanced',
			'documents',
			__( 'Default document height', 'skaut-drive-documents' ),
			__( 'A CSS length, e.g. 640px or 80vh. A number without a unit is in pixels.', 'skaut-drive-documents' )
		);
		self::$folder_layout = new Select_Option(
			'folder_type',
			'list',
			array(
				'list' => __( 'List', 'skaut-drive-documents' ),
				'grid' => __( 'Grid', 'skaut-drive-documents' ),
			),
			'advanced',
			'folders',
			__( 'Default folder layout', 'skaut-drive-documents' )
		);
		self::$order_by      = new Select_Option(
			'order_by',
			'name_asc',
			self::ordering_choices(),
			'advanced',
			'folders',
			__( 'Default file ordering', 'skaut-drive-documents' )
		);
		self::$cache_minutes = new Integer_Option(
			'cache_minutes',
			10,
			'advanced',
			'folders',
			__( 'Cache folder content (minutes)', 'skaut-drive-documents' ),
			__( 'Folder content is loaded from Google Drive at most this often. Use 0 to always load it.', 'skaut-drive-documents' )
		);
	}

	/**
	 * Returns the possible orderings of files.
	 *
	 * @return array<string, string>
	 */
	public static function ordering_choices(): array {
		return array(
			'name_asc' => __( 'Name (A to Z)', 'skaut-drive-documents' ),
			'name_dsc' => __( 'Name (Z to A)', 'skaut-drive-documents' ),
			'time_dsc' => __( 'Newest first', 'skaut-drive-documents' ),
			'time_asc' => __( 'Oldest first', 'skaut-drive-documents' ),
		);
	}

	/**
	 * Returns the top private domain of a host, e.g. `example.com` for `www.example.com`.
	 *
	 * Google asks for the top private domain when registering an app. Public suffixes with two parts (e.g. `co.uk`) are not detected, as there is no list of them in WordPress.
	 *
	 * @param string $host The host.
	 */
	private static function top_private_domain( string $host ): string {
		if ( 1 === preg_match( '/^[0-9.]+$|^\[|^localhost$/', $host ) ) {
			return $host;
		}

		$parts = explode( '.', $host );

		return implode( '.', array_slice( $parts, -2 ) );
	}
}
