<?php
/**
 * Contains the Rest_Controller class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Rest;

use Sgdd\Drive;
use Sgdd\Drive_File;
use Sgdd\Exceptions\Sgdd_Exception;
use Sgdd\Network;
use Sgdd\Options;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * The REST API used by the block editor and the settings page.
 */
final class Rest_Controller {

	public const NAMESPACE = 'skaut-drive-documents/v1';

	/**
	 * Registers the routes.
	 */
	public static function register_routes(): void {
		$path_arg = array(
			'type'     => 'array',
			'items'    => array(
				'type'    => 'string',
				'pattern' => '^[A-Za-z0-9_-]+$',
			),
			'default'  => array(),
			'required' => false,
		);

		register_rest_route(
			self::NAMESPACE,
			'/browse',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => self::wrap( array( self::class, 'browse' ) ),
				'permission_callback' => static fn (): bool => current_user_can( 'edit_posts' ),
				'args'                => array( 'path' => $path_arg ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/sharing',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => self::wrap( array( self::class, 'get_sharing' ) ),
					'permission_callback' => static fn (): bool => current_user_can( 'edit_posts' ),
					'args'                => array( 'path' => $path_arg ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => self::wrap( array( self::class, 'share' ) ),
					'permission_callback' => static fn (): bool => current_user_can( 'publish_posts' ),
					'args'                => array( 'path' => $path_arg ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/sheets',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => self::wrap( array( self::class, 'sheets' ) ),
				'permission_callback' => static fn (): bool => current_user_can( 'edit_posts' ),
				'args'                => array( 'path' => $path_arg ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/root-selection',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => self::wrap( array( self::class, 'root_selection' ) ),
				'permission_callback' => static fn (): bool => Network::can_edit_connection(),
				'args'                => array( 'path' => $path_arg ),
			)
		);
	}

	/**
	 * Lists a folder inside the root folder for the file picker of the blocks.
	 *
	 * The path starts with the root folder. An empty path means the root folder.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function browse( WP_REST_Request $request ): array {
		$path = Drive::sanitize_path( $request->get_param( 'path' ) );

		if ( array() === $path ) {
			$path = array( Options::$root_path->get_root_id() );
		}

		Drive::check_path( $path );

		$breadcrumbs = array();

		foreach ( $path as $index => $id ) {
			$breadcrumbs[] = array(
				'id'   => $id,
				'name' => 0 === $index ? self::root_name() : Drive::get_name( $id ),
			);
		}

		$items = array_map(
			static fn ( Drive_File $file ): array => $file->to_array(),
			Drive::list_folder( Drive::last( $path ) )
		);

		return array(
			'path'  => $breadcrumbs,
			'items' => $items,
		);
	}

	/**
	 * Returns whether anyone with the link can view a file.
	 *
	 * The path is the path to the file, ending with the ID of the file.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function get_sharing( WP_REST_Request $request ): array {
		$path = Drive::sanitize_path( $request->get_param( 'path' ) );
		Drive::check_path( $path );

		return array(
			'public'   => Drive::is_public( Drive::last( $path ) ),
			'canShare' => current_user_can( 'publish_posts' ),
		);
	}

	/**
	 * Returns the names of the sheets of a spreadsheet.
	 *
	 * The path is the path to the spreadsheet, ending with its ID.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function sheets( WP_REST_Request $request ): array {
		$path = Drive::sanitize_path( $request->get_param( 'path' ) );
		Drive::check_path( $path );

		return array(
			'sheets' => array_column( Drive::content( Drive::last( $path ), 'gsheet' ), 'name' ),
		);
	}

	/**
	 * Lets anyone with the link view a file, or a folder and the files in it.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function share( WP_REST_Request $request ): array {
		$path = Drive::sanitize_path( $request->get_param( 'path' ) );
		Drive::check_path( $path );

		return array(
			'public' => true,
			'count'  => Drive::share_publicly( Drive::last( $path ) ),
		);
	}

	/**
	 * Lists the drives, or the subfolders of a folder for choosing the root folder.
	 *
	 * The path starts with `root` (My Drive) or the ID of a shared drive. An empty path lists the drives.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function root_selection( WP_REST_Request $request ): array {
		$path = Drive::sanitize_path( $request->get_param( 'path' ) );

		if ( array() === $path ) {
			return array(
				'path'    => array(),
				'folders' => array_merge(
					array(
						array(
							'id'   => 'root',
							'name' => __( 'My Drive', 'skaut-drive-documents' ),
						),
					),
					Drive::list_drives()
				),
			);
		}

		$breadcrumbs = array();

		foreach ( $path as $index => $id ) {
			$breadcrumbs[] = array(
				'id'   => $id,
				'name' => Drive::get_name( $id, 0 === $index ),
			);
		}

		$folders = array_map(
			static fn ( Drive_File $file ): array => array(
				'id'   => $file->id,
				'name' => $file->name,
			),
			Drive::list_folder( Drive::last( $path ), 'name_asc', true )
		);

		return array(
			'path'    => $breadcrumbs,
			'folders' => $folders,
		);
	}

	/**
	 * Wraps a callback so that the exceptions of the plugin are returned as REST errors.
	 *
	 * @param callable(WP_REST_Request<array<string, mixed>>): array<string, mixed> $callback The callback.
	 *
	 * @return callable(WP_REST_Request<array<string, mixed>>): (WP_REST_Response|WP_Error)
	 */
	public static function wrap( callable $callback ): callable {
		return static function ( WP_REST_Request $request ) use ( $callback ) {
			try {
				return rest_ensure_response( $callback( $request ) );
			} catch ( Sgdd_Exception $e ) {
				return new WP_Error( 'sgdd_error', $e->getMessage(), array( 'status' => $e->get_http_status() ) );
			}
		};
	}

	/**
	 * Returns the name of the root folder shown in the file picker.
	 *
	 * @throws Sgdd_Exception An error.
	 */
	private static function root_name(): string {
		$path = Options::$root_path->get();

		return Drive::get_name( Drive::last( $path ), 1 === count( $path ) );
	}
}
