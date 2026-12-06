<?php
/**
 * Contains the Dashboard class.
 *
 * @package skaut-drive-documents
 */

declare( strict_types = 1 );

namespace Sgdd\Admin;

use Sgdd\Blocks\Markup;
use Sgdd\Blocks\Recent_Block;
use Sgdd\Drive_File;
use Sgdd\Drive_Search;
use Sgdd\Exceptions\Sgdd_Exception;
use Sgdd\Google_Client;
use Sgdd\Options;

/**
 * Shows the recently changed documents in the administration: a dashboard widget and a page with the full list.
 */
final class Dashboard {

	public const PAGE = 'sgdd_recent';

	/**
	 * The periods offered on the page, in days.
	 *
	 * @var list<int>
	 */
	private const PERIODS = array( 7, 30, 90, 365 );

	/**
	 * Registers the hooks.
	 */
	public static function init(): void {
		add_action( 'wp_dashboard_setup', array( self::class, 'add_widget' ) );
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Adds the dashboard widget for users who can edit posts.
	 */
	public static function add_widget(): void {
		if ( ! Google_Client::is_authorized() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_add_dashboard_widget( 'sgdd_recent', __( 'Recently changed documents', 'skaut-drive-documents' ), array( self::class, 'widget' ) );
	}

	/**
	 * Adds the page with all the recently changed documents to the Dashboard menu.
	 */
	public static function add_page(): void {
		if ( ! Google_Client::is_authorized() ) {
			return;
		}

		add_dashboard_page(
			__( 'Recently changed documents', 'skaut-drive-documents' ),
			__( 'Changed documents', 'skaut-drive-documents' ),
			'edit_posts',
			self::PAGE,
			array( self::class, 'page' )
		);
	}

	/**
	 * Enqueues the styles of the file badges on the dashboard and the page.
	 *
	 * @param string $hook The current admin page.
	 */
	public static function enqueue( string $hook ): void {
		if ( 'index.php' === $hook || str_ends_with( $hook, 'page_' . self::PAGE ) ) {
			wp_enqueue_style( 'sgdd-blocks' );
		}
	}

	/**
	 * Renders the dashboard widget.
	 */
	public static function widget(): void {
		echo self::list( 30, 8, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in list().
		echo '<p class="sgdd-dashboard__more"><a href="' . esc_url( admin_url( 'index.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Show all changed documents', 'skaut-drive-documents' ) . ' →</a></p>';
	}

	/**
	 * Renders the page.
	 */
	public static function page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only a filter of the list.
		$days = isset( $_GET['days'] ) ? Recent_Block::number( sanitize_text_field( wp_unslash( $_GET['days'] ) ), 1, 365 ) : 30;

		echo '<div class="wrap sgdd-dashboard">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		echo '<p>' . esc_html__( 'The documents changed lately in the root folder of the plugin and its subfolders.', 'skaut-drive-documents' ) . '</p>';
		echo '<ul class="subsubsub">';

		foreach ( self::PERIODS as $index => $period ) {
			/* translators: %d: A number of days */
			$label = sprintf( _n( 'Last %d day', 'Last %d days', $period, 'skaut-drive-documents' ), $period );
			echo '<li><a href="' . esc_url( admin_url( 'index.php?page=' . self::PAGE . '&days=' . $period ) ) . '"' . ( $period === $days ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>' . ( $index < count( self::PERIODS ) - 1 ? ' |' : '' ) . '</li>';
		}

		echo '</ul><br class="clear">';
		echo self::list( $days, 50, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in list().
		echo '</div>';
	}

	/**
	 * Renders the list of recently changed documents.
	 *
	 * @param int  $days How many days back to look.
	 * @param int  $count The most documents to show.
	 * @param bool $compact Whether to render the short list of the widget instead of a table.
	 */
	public static function list( int $days, int $count, bool $compact ): string {
		try {
			$files = Drive_Search::recent( Options::$root_path->get_root_id(), $days, $count );
		} catch ( Sgdd_Exception $e ) {
			return '<div class="notice notice-error inline"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
		}

		if ( array() === $files ) {
			/* translators: %d: A number of days */
			return '<p>' . esc_html( sprintf( _n( 'Nothing has changed in the last %d day.', 'Nothing has changed in the last %d days.', $days, 'skaut-drive-documents' ), $days ) ) . '</p>';
		}

		return $compact ? self::compact_list( $files ) : self::table( $files );
	}

	/**
	 * Renders the short list of the widget.
	 *
	 * @param list<Drive_File> $files The files.
	 */
	private static function compact_list( array $files ): string {
		$html = '<ul class="sgdd-dashboard__list">';

		foreach ( $files as $file ) {
			$html .= '<li>' . Markup::badge( $file->kind() ) . '<span class="sgdd-dashboard__text">' . self::link( $file ) .
				'<span class="sgdd-dashboard__time">' . esc_html( self::ago( $file ) ) . '</span></span></li>';
		}

		return $html . '</ul>';
	}

	/**
	 * Renders the table of the page.
	 *
	 * @param list<Drive_File> $files The files.
	 */
	private static function table( array $files ): string {
		$html = '<table class="widefat striped sgdd-dashboard__table"><thead><tr>' .
			'<th scope="col">' . esc_html__( 'Document', 'skaut-drive-documents' ) . '</th>' .
			'<th scope="col">' . esc_html__( 'Changed', 'skaut-drive-documents' ) . '</th>' .
			'<th scope="col">' . esc_html__( 'Size', 'skaut-drive-documents' ) . '</th>' .
			'</tr></thead><tbody>';

		foreach ( $files as $file ) {
			$time  = strtotime( $file->modified_time );
			$date  = false !== $time ? strval( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) ) : '';
			$html .= '<tr><td>' . Markup::badge( $file->kind() ) . ' ' . self::link( $file ) . '</td>' .
				'<td>' . esc_html( $date ) . '<br><span class="description">' . esc_html( self::ago( $file ) ) . '</span></td>' .
				'<td>' . esc_html( null !== $file->size ? strval( size_format( $file->size, 1 ) ) : '—' ) . '</td></tr>';
		}

		return $html . '</tbody></table>';
	}

	/**
	 * Returns a link opening a file in Google Drive.
	 *
	 * @param Drive_File $file The file.
	 */
	private static function link( Drive_File $file ): string {
		return '<a href="' . esc_url( Drive_File::open_url_for( $file->id, $file->kind() ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $file->name ) . '</a>';
	}

	/**
	 * Returns how long ago a file was changed, e.g. "2 days ago".
	 *
	 * @param Drive_File $file The file.
	 */
	private static function ago( Drive_File $file ): string {
		$time = strtotime( $file->modified_time );

		/* translators: %s: A time span, e.g. "2 days" */
		return false !== $time ? sprintf( __( '%s ago', 'skaut-drive-documents' ), human_time_diff( $time ) ) : '';
	}
}
