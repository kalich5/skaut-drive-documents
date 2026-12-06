/**
 * The Drive folder block on the website: previews and opening subfolders in the block.
 */
import { __ } from '@wordpress/i18n';

import { blockData, request } from '../../ts/frontend/api';
import { initPreview } from '../../ts/frontend/preview';

interface FolderResponse {
	path: Array< { id: string; name: string } >;
	html: string;
}

initPreview();

// The subfolders opened in each block, below the folder of the block.
const paths = new WeakMap< HTMLElement, Array< string > >();

function breadcrumbs(
	block: HTMLElement,
	path: FolderResponse[ 'path' ]
): void {
	const nav = block.querySelector< HTMLElement >( '.sgdd-folder__path' );
	if ( ! nav ) {
		return;
	}
	nav.hidden = path.length === 0;
	const items = [
		{ id: '', name: block.dataset.sgddRootName ?? '' },
		...path,
	];
	nav.replaceChildren(
		...items.flatMap( ( item, index ) => {
			const last = index === items.length - 1;
			const element = document.createElement( last ? 'span' : 'button' );
			element.className = 'sgdd-folder__crumb';
			element.textContent = item.name;
			if ( last ) {
				element.setAttribute( 'aria-current', 'location' );
			} else {
				( element as HTMLButtonElement ).type = 'button';
				element.addEventListener(
					'click',
					() =>
						void open(
							block,
							path.slice( 0, index ).map( ( crumb ) => crumb.id )
						)
				);
			}
			if ( index === 0 ) {
				return [ element ];
			}
			const separator = document.createElement( 'span' );
			separator.className = 'sgdd-folder__separator';
			separator.setAttribute( 'aria-hidden', 'true' );
			separator.textContent = '›';
			return [ separator, element ];
		} )
	);
}

async function open( block: HTMLElement, path: Array< string > ) {
	const content = block.querySelector< HTMLElement >(
		'.sgdd-folder__content'
	);
	if ( ! content ) {
		return;
	}
	block.setAttribute( 'aria-busy', 'true' );
	try {
		const response = await request< FolderResponse >( blockData( block ), {
			path,
		} );
		// The HTML is rendered and escaped by the plugin.
		content.innerHTML = response.html;
		paths.set( block, path );
		breadcrumbs( block, response.path );
	} catch ( error ) {
		const message = document.createElement( 'p' );
		message.className = 'sgdd-folder__error';
		message.textContent =
			__( 'The folder couldn’t be opened.', 'skaut-drive-documents' ) +
			' ' +
			( error instanceof Error ? error.message : '' );
		content.replaceChildren( message );
	} finally {
		block.removeAttribute( 'aria-busy' );
	}
}

document.addEventListener( 'click', ( event ) => {
	if ( event.defaultPrevented || event.button !== 0 || event.ctrlKey ) {
		return;
	}
	const link = (
		event.target as Element | null
	 )?.closest< HTMLAnchorElement >( 'a[data-sgdd-folder]' );
	const block = link?.closest< HTMLElement >( '[data-sgdd-base]' );
	if ( ! link || ! block || ! block.querySelector( '.sgdd-folder__path' ) ) {
		return;
	}
	event.preventDefault();
	void open( block, [
		...( paths.get( block ) ?? [] ),
		link.dataset.sgddFolder ?? '',
	] );
} );
