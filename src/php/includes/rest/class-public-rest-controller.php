<?php
/**
 * Contains the Public_Rest_Controller class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Rest;

use Sgdd\Blocks\Access;
use Sgdd\Blocks\File_List;
use Sgdd\Blocks\Folder_Block;
use Sgdd\Blocks\List_Options;
use Sgdd\Drive;
use Sgdd\Drive_Search;
use Sgdd\Exceptions\Outside_Root_Exception;
use Sgdd\Exceptions\Sgdd_Exception;
use Sgdd\Signature;
use WP_REST_Request;
use WP_REST_Server;

/**
 * The REST API used by the blocks on the website: folder navigation and search.
 *
 * The routes are public, but they only work with the path of a block, which the block renders with a signature (see `Signature`). Blocks for logged-in users also need a logged-in user.
 */
final class Public_Rest_Controller {

	/**
	 * The most search results returned.
	 */
	public const MAX_RESULTS = 50;

	/**
	 * Registers the routes.
	 */
	public static function register_routes(): void {
		$path_arg = array(
			'type'    => 'array',
			'items'   => array(
				'type'    => 'string',
				'pattern' => '^[A-Za-z0-9_-]+$',
			),
			'default' => array(),
		);
		$args     = array(
			'base'      => array_merge( $path_arg, array( 'required' => true ) ),
			'signature' => array(
				'type'     => 'string',
				'required' => true,
			),
			// The display options of the block, as JSON.
			'options'   => array(
				'type'    => 'string',
				'default' => '{}',
			),
		);

		register_rest_route(
			Rest_Controller::NAMESPACE,
			'/folder',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => Rest_Controller::wrap( array( self::class, 'folder' ) ),
				'permission_callback' => '__return_true',
				'args'                => array_merge( $args, array( 'path' => $path_arg ) ),
			)
		);

		register_rest_route(
			Rest_Controller::NAMESPACE,
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => Rest_Controller::wrap( array( self::class, 'search' ) ),
				'permission_callback' => '__return_true',
				'args'                => array_merge(
					$args,
					array(
						'query' => array(
							'type'      => 'string',
							'required'  => true,
							'minLength' => 2,
							'maxLength' => 200,
						),
					)
				),
			)
		);
	}

	/**
	 * Lists a subfolder of a folder block.
	 *
	 * `base` is the signed path of the block, `path` the subfolders opened below it.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function folder( WP_REST_Request $request ): array {
		$attributes = self::attributes( $request );
		$path       = array_merge( self::base( $request, $attributes ), Drive::sanitize_path( $request->get_param( 'path' ) ) );
		Drive::check_path( $path );

		$names = array();

		foreach ( Drive::sanitize_path( $request->get_param( 'path' ) ) as $id ) {
			$names[] = array(
				'id'   => $id,
				'name' => Drive::get_name( $id ),
			);
		}

		return array(
			'path' => $names,
			'html' => Folder_Block::content( $path, $attributes ),
		);
	}

	/**
	 * Searches the folder of a search block.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws Sgdd_Exception An error.
	 */
	public static function search( WP_REST_Request $request ): array {
		$attributes = self::attributes( $request );
		$base       = self::base( $request, $attributes );
		$limit      = isset( $attributes['limit'] ) && is_numeric( $attributes['limit'] ) ? max( 1, min( self::MAX_RESULTS, intval( $attributes['limit'] ) ) ) : 10;
		$files      = Drive_Search::search( Drive::last( $base ), strval( $request->get_param( 'query' ) ), $limit );

		return array(
			'count' => count( $files ),
			'html'  => File_List::render( $files, List_Options::from_attributes( $attributes ), __( 'Nothing was found.', 'skaut-drive-documents' ) ),
		);
	}

	/**
	 * Returns the display options sent by the block, as block attributes.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 *
	 * @return array<string, mixed>
	 */
	private static function attributes( WP_REST_Request $request ): array {
		$options = json_decode( strval( $request->get_param( 'options' ) ), true );

		return is_array( $options ) ? $options : array();
	}

	/**
	 * Returns the path of the block after checking its signature and the visibility of the block.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @param array<string, mixed>                  $attributes The display options sent by the block.
	 *
	 * @return list<string>
	 *
	 * @throws Outside_Root_Exception The signature is not valid or the user can't see the block.
	 */
	private static function base( WP_REST_Request $request, array $attributes ): array {
		$base       = Drive::sanitize_path( $request->get_param( 'base' ) );
		$visibility = Access::visibility( $attributes );

		if ( array() === $base || ! Signature::verify_path( strval( $request->get_param( 'signature' ) ), $base, $visibility ) ) {
			throw new Outside_Root_Exception();
		}

		if ( ! Access::allowed( $visibility ) ) {
			throw new Outside_Root_Exception();
		}

		return $base;
	}
}
