<?php
/**
 * Contains the Drive_File class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd;

/**
 * A file or folder in Google Drive and the URLs for showing, editing and downloading it.
 *
 * @SuppressWarnings("PHPMD.TooManyPublicMethods")
 */
final class Drive_File {

	public const FOLDER = 'application/vnd.google-apps.folder';

	public const SHORTCUT = 'application/vnd.google-apps.shortcut';

	/**
	 * The kinds of files, by MIME type. The kind decides the icon and the URLs used.
	 *
	 * @var array<string, string>
	 */
	private const KINDS = array(
		self::FOLDER                                      => 'folder',
		'application/vnd.google-apps.document'            => 'gdoc',
		'application/vnd.google-apps.spreadsheet'         => 'gsheet',
		'application/vnd.google-apps.presentation'        => 'gslides',
		'application/vnd.google-apps.form'                => 'gform',
		'application/vnd.google-apps.drawing'             => 'gdrawing',
		'application/pdf'                                 => 'pdf',
		'application/msword'                              => 'word',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'word',
		'application/vnd.oasis.opendocument.text'         => 'word',
		'application/rtf'                                 => 'word',
		'application/vnd.ms-excel'                        => 'excel',
		'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'excel',
		'application/vnd.oasis.opendocument.spreadsheet'  => 'excel',
		'text/csv'                                        => 'excel',
		'application/vnd.ms-powerpoint'                   => 'powerpoint',
		'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'powerpoint',
		'application/vnd.oasis.opendocument.presentation' => 'powerpoint',
		'application/zip'                                 => 'archive',
		'application/x-zip-compressed'                    => 'archive',
		'application/x-7z-compressed'                     => 'archive',
		'application/x-rar-compressed'                    => 'archive',
	);

	/**
	 * The path segments of Google editors, by kind.
	 *
	 * @var array<string, string>
	 */
	private const EDITORS = array(
		'gdoc'       => 'document',
		'gsheet'     => 'spreadsheets',
		'gslides'    => 'presentation',
		'gform'      => 'forms',
		'gdrawing'   => 'drawings',
		'word'       => 'document',
		'excel'      => 'spreadsheets',
		'powerpoint' => 'presentation',
	);

	/**
	 * Constructs the file.
	 *
	 * @param string   $id The ID of the file.
	 * @param string   $name The name of the file.
	 * @param string   $mime_type The MIME type of the file.
	 * @param string   $modified_time The time of the last modification in RFC 3339.
	 * @param int|null $size The size in bytes, null for Google formats and folders.
	 * @param string   $thumbnail_link A short-lived link to a thumbnail, if any.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $name,
		public readonly string $mime_type,
		public readonly string $modified_time = '',
		public readonly ?int $size = null,
		public readonly string $thumbnail_link = ''
	) {}

	/**
	 * Creates the file from a Google Drive API file object, resolving shortcuts to their targets.
	 *
	 * @param \Sgdd\Vendor\Google\Service\Drive\DriveFile $file The API file object.
	 */
	public static function from_api( \Sgdd\Vendor\Google\Service\Drive\DriveFile $file ): self {
		$id        = strval( $file->getId() );
		$mime_type = strval( $file->getMimeType() );
		$shortcut  = $file->getShortcutDetails();

		if ( self::SHORTCUT === $mime_type && null !== $shortcut ) {
			$id        = strval( $shortcut->getTargetId() );
			$mime_type = strval( $shortcut->getTargetMimeType() );
		}

		$size = $file->getSize();

		return new self(
			$id,
			strval( $file->getName() ),
			$mime_type,
			strval( $file->getModifiedTime() ),
			null !== $size && '' !== $size ? intval( $size ) : null,
			true === $file->getHasThumbnail() ? strval( $file->getThumbnailLink() ) : ''
		);
	}

	/**
	 * Creates the file from an array created by `to_array()`.
	 *
	 * @param array<string, mixed> $data The data.
	 */
	public static function from_array( array $data ): self {
		return new self(
			strval( $data['id'] ?? '' ),
			strval( $data['name'] ?? '' ),
			strval( $data['mimeType'] ?? '' ),
			strval( $data['modifiedTime'] ?? '' ),
			isset( $data['size'] ) && is_numeric( $data['size'] ) ? intval( $data['size'] ) : null,
			strval( $data['thumbnailLink'] ?? '' )
		);
	}

	/**
	 * Converts the file to an array, e.g. for caching or the REST API.
	 *
	 * @return array{id: string, name: string, mimeType: string, modifiedTime: string, size: int|null, thumbnailLink: string, kind: string, isFolder: bool}
	 */
	public function to_array(): array {
		return array(
			'id'            => $this->id,
			'name'          => $this->name,
			'mimeType'      => $this->mime_type,
			'modifiedTime'  => $this->modified_time,
			'size'          => $this->size,
			'thumbnailLink' => $this->thumbnail_link,
			'kind'          => $this->kind(),
			'isFolder'      => $this->is_folder(),
		);
	}

	/**
	 * Returns whether the file is a folder.
	 */
	public function is_folder(): bool {
		return self::FOLDER === $this->mime_type;
	}

	/**
	 * Returns the kind of the file, e.g. `pdf`, `gdoc` or `image`.
	 */
	public function kind(): string {
		return self::kind_of( $this->mime_type );
	}

	/**
	 * Returns the URL for embedding a read-only preview of the file.
	 */
	public function preview_url(): string {
		return self::preview_url_for( $this->id, $this->kind() );
	}

	/**
	 * Returns the kind of a file with the given MIME type.
	 *
	 * @param string $mime_type The MIME type.
	 */
	public static function kind_of( string $mime_type ): string {
		if ( isset( self::KINDS[ $mime_type ] ) ) {
			return self::KINDS[ $mime_type ];
		}

		foreach ( array( 'image', 'video', 'audio', 'text' ) as $kind ) {
			if ( str_starts_with( $mime_type, $kind . '/' ) ) {
				return $kind;
			}
		}

		return 'file';
	}

	/**
	 * Returns the URL for embedding a read-only preview of a file.
	 *
	 * @param string $id The ID of the file.
	 * @param string $kind The kind of the file.
	 */
	public static function preview_url_for( string $id, string $kind ): string {
		$id = rawurlencode( $id );

		return match ( $kind ) {
			'gdoc'    => 'https://docs.google.com/document/d/' . $id . '/preview',
			'gsheet'  => 'https://docs.google.com/spreadsheets/d/' . $id . '/preview',
			'gslides' => 'https://docs.google.com/presentation/d/' . $id . '/embed?start=false&loop=false',
			'gform'   => 'https://docs.google.com/forms/d/' . $id . '/viewform?embedded=true',
			'folder'  => 'https://drive.google.com/embeddedfolderview?id=' . $id . '#list',
			default   => 'https://drive.google.com/file/d/' . $id . '/preview',
		};
	}

	/**
	 * Returns the URL of the Google editor of a file, or null if the file can't be edited in Google Drive.
	 *
	 * Microsoft Office files are edited in the Office compatibility mode of Google Docs, Sheets and Slides.
	 *
	 * @param string $id The ID of the file.
	 * @param string $kind The kind of the file.
	 */
	public static function edit_url_for( string $id, string $kind ): ?string {
		if ( ! isset( self::EDITORS[ $kind ] ) ) {
			return null;
		}

		$url = 'https://docs.google.com/' . self::EDITORS[ $kind ] . '/d/' . rawurlencode( $id ) . '/edit';

		return in_array( $kind, array( 'word', 'excel', 'powerpoint' ), true ) ? $url . '?rtpof=true' : $url;
	}

	/**
	 * Returns the URL for opening a file in Google Drive.
	 *
	 * @param string $id The ID of the file.
	 * @param string $kind The kind of the file.
	 */
	public static function open_url_for( string $id, string $kind ): string {
		if ( 'folder' === $kind ) {
			return 'https://drive.google.com/drive/folders/' . rawurlencode( $id );
		}

		if ( in_array( $kind, array( 'gdoc', 'gsheet', 'gslides', 'gdrawing' ), true ) ) {
			return 'https://docs.google.com/' . self::EDITORS[ $kind ] . '/d/' . rawurlencode( $id ) . '/view';
		}

		if ( 'gform' === $kind ) {
			return 'https://docs.google.com/forms/d/' . rawurlencode( $id ) . '/viewform';
		}

		return 'https://drive.google.com/file/d/' . rawurlencode( $id ) . '/view';
	}

	/**
	 * Returns the URL for downloading a file, or null if it can't be downloaded. Google formats are downloaded as PDF.
	 *
	 * @param string $id The ID of the file.
	 * @param string $kind The kind of the file.
	 */
	public static function download_url_for( string $id, string $kind ): ?string {
		$id = rawurlencode( $id );

		return match ( $kind ) {
			'gdoc'     => 'https://docs.google.com/document/d/' . $id . '/export?format=pdf',
			'gsheet'   => 'https://docs.google.com/spreadsheets/d/' . $id . '/export?format=pdf',
			'gslides'  => 'https://docs.google.com/presentation/d/' . $id . '/export/pdf',
			'gdrawing' => 'https://docs.google.com/drawings/d/' . $id . '/export/pdf',
			'gform', 'folder' => null,
			default    => 'https://drive.google.com/uc?export=download&id=' . $id,
		};
	}
}
