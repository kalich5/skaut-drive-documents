<?php
/**
 * Contains the Drive_Fixtures class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Tests;

use Sgdd\Drive_File;

/**
 * Prepares the plugin for tests without access to Google Drive.
 *
 * The plugin is marked as authorized and the content of the folders is put in its cache, so no request to Google is made.
 */
final class Drive_Fixtures {

	/**
	 * Marks the plugin as authorized.
	 */
	public static function authorize(): void {
		update_option(
			'sgdd_access_token',
			array(
				'access_token'  => 'test',
				'refresh_token' => 'test',
				'created'       => time(),
				'expires_in'    => 3600,
			)
		);
		update_option( 'sgdd_cache_minutes', 60 );
	}

	/**
	 * Puts the content of a folder in the cache.
	 *
	 * @param string           $folder_id The ID of the folder.
	 * @param list<Drive_File> $files The files in the folder.
	 */
	public static function folder( string $folder_id, array $files ): void {
		$items = array_map( static fn ( Drive_File $file ): array => $file->to_array(), $files );
		$query = "'" . $folder_id . "' in parents and trashed = false";

		foreach ( array( 'folder,name', 'folder,name desc', 'folder,modifiedTime', 'folder,modifiedTime desc' ) as $order ) {
			set_transient( self::key( 'list_' . md5( $folder_id . '|' . $order . '|' . $query ) ), array( 'v' => $items ), HOUR_IN_SECONDS );
		}
	}

	/**
	 * Puts the parents of a file in the cache.
	 *
	 * @param string       $file_id The ID of the file.
	 * @param list<string> $parents The IDs of the parents.
	 */
	public static function parents( string $file_id, array $parents ): void {
		set_transient( self::key( 'parents_' . md5( $file_id ) ), array( 'v' => $parents ), HOUR_IN_SECONDS );
	}

	/**
	 * Puts the real ID of My Drive in the cache.
	 *
	 * @param string $id The ID.
	 */
	public static function my_drive( string $id ): void {
		set_transient( self::key( 'my_drive_id' ), array( 'v' => $id ), HOUR_IN_SECONDS );
	}

	/**
	 * Puts the converted content of a document or a spreadsheet in the cache.
	 *
	 * @param string                                  $file_id The ID of the file.
	 * @param string                                  $kind The kind of the file.
	 * @param list<array{name: string, html: string}> $parts The content.
	 */
	public static function content( string $file_id, string $kind, array $parts ): void {
		set_transient( self::key( 'content_v2_' . md5( $file_id . '|' . $kind ) ), array( 'v' => $parts ), HOUR_IN_SECONDS );
	}

	/**
	 * Puts a file in the cache.
	 *
	 * @param Drive_File $file The file.
	 */
	public static function file( Drive_File $file ): void {
		set_transient( self::key( 'file_' . md5( $file->id ) ), array( 'v' => $file->to_array() ), HOUR_IN_SECONDS );
	}

	/**
	 * Puts the results of a full-text search in the cache.
	 *
	 * @param string           $folder_id The ID of the folder searched.
	 * @param string           $text The text searched for.
	 * @param int              $limit The most results.
	 * @param list<Drive_File> $files The results.
	 */
	public static function search( string $folder_id, string $text, int $limit, array $files ): void {
		$items = array_map( static fn ( Drive_File $file ): array => $file->to_array(), $files );
		set_transient( self::key( 'search_' . md5( $folder_id . '|' . $text . '|' . $limit ) ), array( 'v' => $items ), HOUR_IN_SECONDS );
	}

	/**
	 * Puts the recently changed files of a folder in the cache.
	 *
	 * @param string           $folder_id The ID of the folder.
	 * @param int              $days How many days back.
	 * @param int              $limit The most results.
	 * @param list<Drive_File> $files The results.
	 */
	public static function recent( string $folder_id, int $days, int $limit, array $files ): void {
		$since = gmdate( 'Y-m-d\TH:00:00\Z', time() - $days * DAY_IN_SECONDS );
		$items = array_map( static fn ( Drive_File $file ): array => $file->to_array(), $files );
		set_transient( self::key( 'recent_' . md5( $folder_id . '|' . $since . '|' . $limit ) ), array( 'v' => $items ), HOUR_IN_SECONDS );
	}

	/**
	 * Returns some files of different kinds.
	 *
	 * @return list<Drive_File>
	 */
	public static function files(): array {
		return array(
			new Drive_File( 'folder1', 'Meetings', Drive_File::FOLDER, '2026-01-02T10:00:00Z' ),
			new Drive_File( 'pdf1', 'Report <2025>.pdf', 'application/pdf', '2026-01-03T10:00:00Z', 2_000_000 ),
			new Drive_File( 'doc1', 'Plan', 'application/vnd.google-apps.document', '2026-01-04T10:00:00Z' ),
		);
	}

	/**
	 * Returns the name of the transient for a cache key.
	 *
	 * @param string $key The cache key.
	 */
	private static function key( string $key ): string {
		return 'sgdd_' . intval( get_option( 'sgdd_cache_generation', 0 ) ) . '_' . $key;
	}
}
