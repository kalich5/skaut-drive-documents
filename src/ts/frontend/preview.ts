/**
 * Opens files in a preview dialog on the page: shared by the folder, search and recent changes blocks.
 */
import { __ } from '@wordpress/i18n';

let dialog: HTMLDialogElement | null = null;

function createDialog(): HTMLDialogElement {
	const element = document.createElement( 'dialog' );
	element.className = 'sgdd-dialog';
	element.innerHTML =
		'<div class="sgdd-dialog__header">' +
		'<span class="sgdd-dialog__title"></span>' +
		'<a class="sgdd-button sgdd-dialog__open" target="_blank" rel="noopener noreferrer"></a>' +
		'<button type="button" class="sgdd-dialog__close"><span aria-hidden="true">×</span></button>' +
		'</div>' +
		'<iframe class="sgdd-dialog__frame" allow="autoplay; fullscreen" allowfullscreen></iframe>';

	const open = element.querySelector( '.sgdd-dialog__open' ) as HTMLElement;
	open.textContent = __( 'Open in a new tab', 'skaut-drive-documents' );
	const close = element.querySelector(
		'.sgdd-dialog__close'
	) as HTMLButtonElement;
	close.setAttribute( 'aria-label', __( 'Close', 'skaut-drive-documents' ) );
	close.addEventListener( 'click', () => element.close() );

	// Clicking the backdrop closes the dialog.
	element.addEventListener( 'click', ( event ) => {
		if ( event.target === element ) {
			element.close();
		}
	} );
	element.addEventListener( 'close', () => {
		( element.querySelector( 'iframe' ) as HTMLIFrameElement ).src =
			'about:blank';
		document.documentElement.classList.remove( 'sgdd-dialog-open' );
	} );

	document.body.appendChild( element );
	return element;
}

function openPreview( link: HTMLAnchorElement ): void {
	dialog ??= createDialog();
	const title =
		link.querySelector( '.sgdd-item__name' )?.textContent ?? link.title;
	(
		dialog.querySelector( '.sgdd-dialog__title' ) as HTMLElement
	 ).textContent = title;
	( dialog.querySelector( '.sgdd-dialog__open' ) as HTMLAnchorElement ).href =
		link.href;
	const frame = dialog.querySelector( 'iframe' ) as HTMLIFrameElement;
	frame.title = title;
	frame.src = link.dataset.sgddPreview ?? link.href;
	document.documentElement.classList.add( 'sgdd-dialog-open' );
	dialog.showModal();
}

declare global {
	interface Window {
		sgddPreview?: boolean;
	}
}

/**
 * Starts opening the previews. Each block script calls it; the listeners are only added once.
 */
export function initPreview(): void {
	if ( window.sgddPreview ) {
		return;
	}
	window.sgddPreview = true;

	document.addEventListener( 'click', ( event ) => {
		if (
			event.defaultPrevented ||
			event.button !== 0 ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}
		const link = (
			event.target as Element | null
		 )?.closest< HTMLAnchorElement >( 'a[data-sgdd-preview]' );
		if ( ! link ) {
			return;
		}
		event.preventDefault();
		openPreview( link );
	} );

	// Thumbnails from Google Drive expire, fall back to the file type badge.
	document.addEventListener(
		'error',
		( event ) => {
			const target = event.target as Element | null;
			if (
				target instanceof HTMLImageElement &&
				target.closest( '.sgdd-item__thumb' )
			) {
				target.remove();
			}
		},
		true
	);
}
