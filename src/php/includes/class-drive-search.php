<?php
/**
 * Contains the Drive_Search class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

use Sgdd\Exceptions\API_Exception;
use Sgdd\Exceptions\Not_Authorized_Exception;
use Sgdd\Exceptions\Not_Found_Exception;
use Sgdd\Vendor\Google\Service\Drive as Drive_Service;

/**
 * Searches Google Drive inside a folder and its subfolders: full-text search and recently changed files.
 *
 * Google Drive can only search a whole drive, not a folder tree, so the results are filtered by walking up their parents. The parents come with the results and are cached, so each folder is only looked up once.
 */
final class Drive_Search {

	/**
	 * The most results read from Google Drive for one search, to keep the time bounded.
	 */
	private const MAX_CANDIDATES = 500;

	/**
	 * The deepest folder nesting followed when checking whether a file is in a folder.
	 */
	private const MAX_DEPTH = 30;

	/**
	 * Finds the files in a folder and its subfolders whose name or content contains a text.
	 *
	 * @param string $folder_id The ID of the folder.
	 * @param string $text The text to find.
	 * @param int    $limit The most results to return.
	 *
	 * @return list<Drive_File> The files, the most relevant first.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception A folder doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function search( string $folder_id, string $text, int $limit ): array {
		$text  = trim( $text );
		$query = "fullText contains '" . Drive::escape_query( $text ) . "' and trashed = false and mimeType != '" . Drive_File::FOLDER . "'";
		$items = Drive::cached(
			'search_' . md5( $folder_id . '|' . $text . '|' . $limit ),
			static fn (): array => self::find( $folder_id, $query, '', $limit )
		);

		return array_map( array( Drive_File::class, 'from_array' ), $items );
	}

	/**
	 * Finds the files in a folder and its subfolders which have changed recently.
	 *
	 * @param string $folder_id The ID of the folder.
	 * @param int    $days How many days back to look.
	 * @param int    $limit The most results to return.
	 *
	 * @return list<Drive_File> The files, the most recently changed first.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception A folder doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function recent( string $folder_id, int $days, int $limit ): array {
		// Rounded to the hour, so the query and the cache key stay the same for a while.
		$since = gmdate( 'Y-m-d\TH:00:00\Z', time() - max( 1, $days ) * DAY_IN_SECONDS );
		$query = "modifiedTime > '" . $since . "' and trashed = false and mimeType != '" . Drive_File::FOLDER . "'";
		$items = Drive::cached(
			'recent_' . md5( $folder_id . '|' . $since . '|' . $limit ),
			static fn (): array => self::find( $folder_id, $query, 'modifiedTime desc', $limit )
		);

		return array_map( array( Drive_File::class, 'from_array' ), $items );
	}

	/**
	 * Checks whether a file is in a folder or any of its subfolders.
	 *
	 * @param string $file_id The ID of the file.
	 * @param string $folder_id The ID of the folder, or `root` for My Drive.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception A file doesn't exist.
	 * @throws API_Exception An API error.
	 */
	public static function is_inside( string $file_id, string $folder_id ): bool {
		$folder_id = Drive::resolve_id( $folder_id );
		$current   = array( $file_id );
		$visited   = array();

		for ( $depth = 0; $depth < self::MAX_DEPTH && array() !== $current; ++$depth ) {
			$next = array();

			foreach ( $current as $id ) {
				$parents = Drive::get_parents( $id );

				if ( in_array( $folder_id, $parents, true ) ) {
					return true;
				}

				$next = array_merge( $next, array_diff( $parents, $visited ) );
			}

			$visited = array_merge( $visited, $current );
			$current = array_values( array_unique( $next ) );
		}

		return false;
	}

	/**
	 * Runs a query and keeps the results inside the folder.
	 *
	 * @param string $folder_id The ID of the folder.
	 * @param string $query The Google Drive query.
	 * @param string $order The ordering, empty for relevance.
	 * @param int    $limit The most results to return.
	 *
	 * @return list<array<string, mixed>> The files, as arrays for the cache.
	 *
	 * @throws Not_Authorized_Exception Not authorized.
	 * @throws Not_Found_Exception A folder doesn't exist.
	 * @throws API_Exception An API error.
	 */
	private static function find( string $folder_id, string $query, string $order, int $limit ): array {
		$found      = array();
		$read       = 0;
		$page_token = null;

		do {
			$response = Google_Client::call(
				static fn ( Drive_Service $drive ) => $drive->files->listFiles( self::list_parameters( $query, $order, $page_token ) )
			);

			foreach ( $response->getFiles() as $file ) {
				++$read;
				Drive::store_parents( strval( $file->getId() ), array_values( $file->getParents() ?? array() ) );

				if ( self::is_inside( strval( $file->getId() ), $folder_id ) ) {
					$found[] = Drive_File::from_api( $file )->to_array();
				}
			}

			$page_token = $response->getNextPageToken();
			$enough     = count( $found ) >= $limit || $read >= self::MAX_CANDIDATES;
		} while ( ! $enough && null !== $page_token && '' !== $page_token );

		return array_slice( $found, 0, $limit );
	}

	/**
	 * Returns the parameters of a listing in the drive of the root folder.
	 *
	 * @param string      $query The Google Drive query.
	 * @param string      $order The ordering, empty for relevance.
	 * @param string|null $page_token The page token.
	 *
	 * @return array<string, mixed>
	 */
	private static function list_parameters( string $query, string $order, ?string $page_token ): array {
		$drive      = Options::$root_path->get_drive_id();
		$parameters = array(
			'q'                         => $query,
			'supportsAllDrives'         => true,
			'includeItemsFromAllDrives' => true,
			'pageSize'                  => 100,
			'pageToken'                 => $page_token,
			'fields'                    => 'nextPageToken, files(' . Drive::FILE_FIELDS . ', parents)',
			'corpora'                   => 'root' === $drive ? 'user' : 'drive',
		);

		if ( 'root' !== $drive ) {
			$parameters['driveId'] = $drive;
		}

		if ( '' !== $order ) {
			$parameters['orderBy'] = $order;
		}

		return $parameters;
	}
}
