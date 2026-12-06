<?php
/**
 * Contains the Links class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Blocks;

use Sgdd\Drive_File;
use Sgdd\File_Proxy;

/**
 * The URLs for opening, previewing and downloading a file, depending on who can see the block.
 *
 * Public blocks link to Google Drive. Blocks for logged-in users link to the file proxy of the plugin, except for Google Forms, which only Google can show.
 */
final class Links {

	/**
	 * Constructs the links of a file.
	 *
	 * @param string $id The ID of the file.
	 * @param string $kind The kind of the file.
	 * @param string $mime_type The MIME type of the file.
	 * @param string $visibility The visibility of the block.
	 */
	public function __construct(
		private string $id,
		private string $kind,
		private string $mime_type,
		private string $visibility
	) {}

	/**
	 * Creates the links of a file.
	 *
	 * @param Drive_File $file The file.
	 * @param string     $visibility The visibility of the block.
	 */
	public static function for_file( Drive_File $file, string $visibility ): self {
		return new self( $file->id, $file->kind(), $file->mime_type, $visibility );
	}

	/**
	 * Returns the URL for opening the file in a new tab.
	 */
	public function open(): string {
		if ( ! $this->proxied() ) {
			return Drive_File::open_url_for( $this->id, $this->kind );
		}

		return File_Proxy::url( $this->id, File_Proxy::can_inline( $this->kind, $this->mime_type ) );
	}

	/**
	 * Returns the URL for a preview embedded in the page, or null if the file can't be previewed.
	 */
	public function preview(): ?string {
		if ( ! $this->proxied() ) {
			return Drive_File::preview_url_for( $this->id, $this->kind );
		}

		return File_Proxy::can_inline( $this->kind, $this->mime_type ) ? File_Proxy::url( $this->id, true ) : null;
	}

	/**
	 * Returns the URL for downloading the file, or null if it can't be downloaded.
	 */
	public function download(): ?string {
		$url = Drive_File::download_url_for( $this->id, $this->kind );

		if ( null === $url || ! $this->proxied() ) {
			return $url;
		}

		return File_Proxy::url( $this->id, false );
	}

	/**
	 * Returns whether the file is sent through the website.
	 */
	public function proxied(): bool {
		return Access::LOGGED_IN === $this->visibility && ! in_array( $this->kind, array( 'folder', 'gform' ), true );
	}
}
