/**
 * The Drive search block on the website.
 */
import { __, _n, sprintf } from '@wordpress/i18n';

import { blockData, request } from '../../ts/frontend/api';
import { initPreview } from '../../ts/frontend/preview';

interface SearchResponse {
	count: number;
	html: string;
}

initPreview();

document.addEventListener( 'submit', ( event ) => {
	const form = ( event.target as Element | null )?.closest< HTMLFormElement >(
		'.sgdd-search__form'
	);
	const block = form?.closest< HTMLElement >( '.sgdd-search' );
	if ( ! form || ! block ) {
		return;
	}
	event.preventDefault();

	const input = form.querySelector< HTMLInputElement >( 'input' );
	const status = block.querySelector< HTMLElement >( '.sgdd-search__status' );
	const results = block.querySelector< HTMLElement >(
		'.sgdd-search__results'
	);
	const query = input?.value.trim() ?? '';
	if ( ! status || ! results || query.length < 2 ) {
		return;
	}

	status.textContent = __( 'Searching…', 'skaut-drive-documents' );
	block.setAttribute( 'aria-busy', 'true' );
	request< SearchResponse >( blockData( block ), { query } )
		.then( ( response ) => {
			// The HTML is rendered and escaped by the plugin.
			results.innerHTML = response.html;
			status.textContent = sprintf(
				/* translators: %d: A number of documents */
				_n(
					'%d document found.',
					'%d documents found.',
					response.count,
					'skaut-drive-documents'
				),
				response.count
			);
		} )
		.catch( ( error: unknown ) => {
			results.replaceChildren();
			status.textContent =
				__( 'The search failed.', 'skaut-drive-documents' ) +
				' ' +
				( error instanceof Error ? error.message : '' );
		} )
		.finally( () => block.removeAttribute( 'aria-busy' ) );
} );
