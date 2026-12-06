<?php
/**
 * Contains the Drive class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use Sgdd\Exceptions\API_Exception;
use Sgdd\Exceptions\Not_Authorized_Exception;
use Sgdd\Exceptions\Not_Found_Exception;
use Sgdd\Exceptions\Outside_Root_Exception;
use Sgdd\Options\Root_Path_Option;
use Sgdd\Vendor\Google\Service\Drive as Drive_Service;
use Sgdd\Vendor\Google\Service\Drive\Permission;
use Sgdd\Vendor\Psr\Http\Message\ResponseInterface;

/**
 * All the Google Drive operations of the plugin, with caching.
 *
 * @SuppressWarnings("PHPMD.TooManyPublicMethods")
 */
final class Drive {

	/**
	 * The fields requested for files.
	 */
	public const FILE_FIELDS = 'id, name, mimeType, modifiedTime, size, hasThumbnail, thumbnailLink, shortcutDetails(targetId, targetMimeType)';

	/**
	 * The name of the option holding the cache generation. Increasing it invalidates the whole cache.
	 */
	private const CACHE_GENERATION_OPTION = 'sgdd_cache_generation';

	/**
	 * Lists the content of a folder, with folders first.
	 *
	 * @param string $folder_id The ID of the folder.
	 * @param string $order_by The ordering, one of the keys of `Options::ordering_choices()`.
	 * @param bool   $folders_only Whether to list only folders.
	 *
	 * @return list<Drive_File>
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The folder doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function list_folder( string $folder_id, string $order_by = 'name_asc', bool $folders_only = false ): array {
		$order = match ( $order_by ) {
			'name_dsc' => 'folder,name desc',
			'time_asc' => 'folder,modifiedTime',
			'time_dsc' => 'folder,modifiedTime desc',
			default    => 'folder,name',
		};
		$query = "'" . self::escape_query( $folder_id ) . "' in parents and trashed = false";

		if ( $folders_only ) {
			$query .= " and mimeType = '" . Drive_File::FOLDER . "'";
		}

		$items = self::cached(
			'list_' . md5( $folder_id . '|' . $order . '|' . $query ),
			static function () use ( $query, $order ): array {
				$items      = array();
				$page_token = null;

				do {
					$response = Google_Client::call(
						static fn ( Drive_Service $drive ) => $drive->files->listFiles(
							array(
								'q'                 => $query,
								'orderBy'           => $order,
								'supportsAllDrives' => true,
								'includeItemsFromAllDrives' => true,
								'pageSize'          => 1000,
								'pageToken'         => $page_token,
								'fields'            => 'nextPageToken, files(' . self::FILE_FIELDS . ')',
							)
						)
					);

					foreach ( $response->getFiles() as $file ) {
						$items[] = Drive_File::from_api( $file )->to_array();
					}

					$page_token = $response->getNextPageToken();
				} while ( null !== $page_token && '' !== $page_token );

				return $items;
			}
		);

		return array_map( array( Drive_File::class, 'from_array' ), $items );
	}

	/**
	 * Returns a file.
	 *
	 * @param string $file_id The ID of the file.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The file doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function get_file( string $file_id ): Drive_File {
		$data = self::cached(
			'file_' . md5( $file_id ),
			static fn (): array => Drive_File::from_api(
				Google_Client::call(
					static fn ( Drive_Service $drive ) => $drive->files->get(
						$file_id,
						array(
							'supportsAllDrives' => true,
							'fields'            => self::FILE_FIELDS,
						)
					)
				)
			)->to_array()
		);

		return Drive_File::from_array( $data );
	}

	/**
	 * Lists all shared drives.
	 *
	 * @return list<array{id: string, name: string}>
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws API_Exception An API error.
	 */
	public static function list_drives(): array {
		$drives     = array();
		$page_token = null;

		do {
			$response = Google_Client::call(
				static fn ( Drive_Service $drive ) => $drive->drives->listDrives(
					array(
						'pageSize'  => 100,
						'pageToken' => $page_token,
						'fields'    => 'nextPageToken, drives(id, name)',
					)
				)
			);

			foreach ( $response->getDrives() as $drive ) {
				$drives[] = array(
					'id'   => strval( $drive->getId() ),
					'name' => strval( $drive->getName() ),
				);
			}

			$page_token = $response->getNextPageToken();
		} while ( null !== $page_token && '' !== $page_token );

		return $drives;
	}

	/**
	 * Returns the name of an item of a path: `root` (My Drive), a shared drive or a folder.
	 *
	 * @param string $id The ID.
	 * @param bool   $is_drive Whether the ID is the first item of a path, i.e. a drive.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The item doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function get_name( string $id, bool $is_drive = false ): string {
		if ( 'root' === $id ) {
			return __( 'My Drive', 'skaut-drive-documents' );
		}

		if ( $is_drive ) {
			return self::cached(
				'drive_' . md5( $id ),
				static fn (): string => strval(
					Google_Client::call(
						static fn ( Drive_Service $drive ) => $drive->drives->get( $id, array( 'fields' => 'name' ) )
					)->getName()
				)
			);
		}

		return self::get_file( $id )->name;
	}

	/**
	 * Checks that a path starts in the root folder and that each folder is in the previous one.
	 *
	 * The path is a list of folder IDs, starting with the root folder of the plugin. When the last item is not a folder (i.e. it is a file in the last folder), it is checked as well.
	 *
	 * @param list<string> $path The path.
	 *
	 * @throws Outside_Root_Exception The path is not inside the root folder.
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception An item of the path doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function check_path( array $path ): void {
		if ( array() === $path || Options::$root_path->get_root_id() !== $path[0] ) {
			throw new Outside_Root_Exception();
		}

		$count = count( $path );

		for ( $i = 1; $i < $count; ++$i ) {
			if ( ! in_array( self::resolve_id( $path[ $i - 1 ] ), self::get_parents( $path[ $i ] ), true ) ) {
				throw new Outside_Root_Exception();
			}
		}
	}

	/**
	 * Lets anyone with the link view a file. For a folder, lets anyone view the folder and every file directly in it.
	 *
	 * @param string $file_id The ID of the file or folder.
	 *
	 * @return int The number of items shared.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The file doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function share_publicly( string $file_id ): int {
		$ids = array( $file_id );

		if ( self::get_file( $file_id )->is_folder() ) {
			foreach ( self::list_folder( $file_id ) as $file ) {
				if ( ! $file->is_folder() ) {
					$ids[] = $file->id;
				}
			}
		}

		foreach ( $ids as $id ) {
			if ( self::is_public( $id, false ) ) {
				continue;
			}

			Google_Client::call(
				static function ( Drive_Service $drive ) use ( $id ) {
					$permission = new Permission();
					$permission->setRole( 'reader' );
					$permission->setType( 'anyone' );

					return $drive->permissions->create( $id, $permission, array( 'supportsAllDrives' => true ) );
				}
			);
		}

		self::clear_cache();

		return count( $ids );
	}

	/**
	 * Returns the content of a Google Docs document or a Google Sheets spreadsheet as clean HTML.
	 *
	 * @param string $file_id The ID of the file.
	 * @param string $kind The kind of the file, `gdoc` or `gsheet`.
	 *
	 * @return list<array{name: string, html: string}> The document as one part, or the sheets of a spreadsheet.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The file doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function content( string $file_id, string $kind ): array {
		return self::cached(
			'content_v2_' . md5( $file_id . '|' . $kind ),
			static function () use ( $file_id, $kind ): array {
				if ( 'gsheet' === $kind ) {
					return Spreadsheet_Content::from_spreadsheet( self::export( $file_id, 'application/zip' ) );
				}

				return array(
					array(
						'name' => '',
						'html' => Document_Content::from_document( self::export( $file_id, 'text/html' ) ),
					),
				);
			}
		);
	}

	/**
	 * Returns whether anyone with the link can view a file.
	 *
	 * @param string $file_id The ID of the file.
	 * @param bool   $use_cache Whether a cached answer may be used.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The file doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function is_public( string $file_id, bool $use_cache = true ): bool {
		$fetch = static function () use ( $file_id ): bool {
			$file = Google_Client::call(
				static fn ( Drive_Service $drive ) => $drive->files->get(
					$file_id,
					array(
						'supportsAllDrives' => true,
						'fields'            => 'permissionIds',
					)
				)
			);

			return array() !== array_intersect( array( 'anyoneWithLink', 'anyone' ), $file->getPermissionIds() ?? array() );
		};

		return $use_cache ? self::cached( 'public_' . md5( $file_id ), $fetch ) : $fetch();
	}

	/**
	 * Returns the name of the transient of a cache key: `sgdd_{generation}_{key}`.
	 *
	 * In the shared mode of a multisite network, the generation is shared and the name gets an `n`, so the cache of the site's own connection is never used.
	 *
	 * @param string $key The cache key.
	 */
	public static function transient_name( string $key ): string {
		return 'sgdd_' . ( Network::is_shared() ? 'n' : '' ) . intval( get_option( self::CACHE_GENERATION_OPTION, 0 ) ) . '_' . $key;
	}

	/**
	 * Invalidates the whole cache of the plugin.
	 */
	public static function clear_cache(): void {
		update_option( self::CACHE_GENERATION_OPTION, intval( get_option( self::CACHE_GENERATION_OPTION, 0 ) ) + 1, true );
	}

	/**
	 * Returns the last item of a path, i.e. the ID of the file or folder the path leads to.
	 *
	 * @param list<string> $path The path.
	 */
	public static function last( array $path ): string {
		return $path[ count( $path ) - 1 ] ?? '';
	}

	/**
	 * Sanitizes a path received from a request.
	 *
	 * @param mixed $value The value.
	 *
	 * @return list<string>
	 */
	public static function sanitize_path( mixed $value ): array {
		return Root_Path_Option::sanitize_path( $value );
	}

	/**
	 * Returns the parents of a file.
	 *
	 * @param string $file_id The ID of the file.
	 *
	 * @return list<string>
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The file doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function get_parents( string $file_id ): array {
		return self::cached(
			'parents_' . md5( $file_id ),
			static fn (): array => array_values(
				Google_Client::call(
					static fn ( Drive_Service $drive ) => $drive->files->get(
						$file_id,
						array(
							'supportsAllDrives' => true,
							'fields'            => 'parents',
						)
					)
				)->getParents() ?? array()
			)
		);
	}

	/**
	 * Stores the parents of a file in the cache, e.g. when they came with a listing.
	 *
	 * @param string       $file_id The ID of the file.
	 * @param list<string> $parents The IDs of its parents.
	 */
	public static function store_parents( string $file_id, array $parents ): void {
		self::store( 'parents_' . md5( $file_id ), $parents );
	}

	/**
	 * Resolves the `root` alias to the real ID of My Drive.
	 *
	 * @param string $id The ID.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The file doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function resolve_id( string $id ): string {
		if ( 'root' !== $id ) {
			return $id;
		}

		return self::cached(
			'my_drive_id',
			static fn (): string => strval(
				Google_Client::call(
					static fn ( Drive_Service $drive ) => $drive->files->get( 'root', array( 'fields' => 'id' ) )
				)->getId()
			)
		);
	}

	/**
	 * Returns a cached value, or computes and caches it.
	 *
	 * @template T
	 *
	 * @param string        $key The cache key.
	 * @param callable(): T $compute Computes the value.
	 *
	 * @return T The value.
	 */
	public static function cached( string $key, callable $compute ): mixed {
		$minutes = Options::$cache_minutes->get();

		if ( 0 === $minutes ) {
			return $compute();
		}

		$transient = self::transient_name( $key );
		$value     = get_transient( $transient );

		if ( is_array( $value ) && array_key_exists( 'v', $value ) ) {
			return $value['v'];
		}

		$result = $compute();
		self::store( $key, $result );

		return $result;
	}

	/**
	 * Escapes a value for use in a Google Drive query string.
	 *
	 * @param string $value The value.
	 */
	public static function escape_query( string $value ): string {
		return addcslashes( $value, "\\'" );
	}

	/**
	 * Exports a Google Docs, Sheets or Slides file in another format.
	 *
	 * @param string $file_id The ID of the file.
	 * @param string $mime_type The MIME type of the export.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception The file doesn't exist.
	 * @throws API_Exception An API error.
	 */
	private static function export( string $file_id, string $mime_type ): string {
		$response = Google_Client::call(
			static fn ( Drive_Service $drive ) => $drive->files->export( $file_id, $mime_type, array( 'alt' => 'media' ) )
		);

		return $response instanceof ResponseInterface ? strval( $response->getBody() ) : '';
	}

	/**
	 * Stores a value in the cache.
	 *
	 * @param string $key The cache key.
	 * @param mixed  $value The value.
	 */
	private static function store( string $key, mixed $value ): void {
		$minutes = Options::$cache_minutes->get();

		if ( $minutes > 0 ) {
			set_transient( self::transient_name( $key ), array( 'v' => $value ), $minutes * MINUTE_IN_SECONDS );
		}
	}
}
