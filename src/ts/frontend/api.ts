/**
 * Calls the public REST API of the plugin from a block on the website.
 */

export interface BlockData {
	base: Array< string >;
	signature: string;
	options: string;
	api: string;
	nonce: string | undefined;
}

/**
 * Reads the data a block rendered for its script (see `Folder_Block` and `Search_Block` in PHP).
 *
 * @param block The block element.
 */
export function blockData( block: HTMLElement ): BlockData {
	return {
		base: JSON.parse( block.dataset.sgddBase ?? '[]' ) as Array< string >,
		signature: block.dataset.sgddSignature ?? '',
		options: block.dataset.sgddOptions ?? '{}',
		api: block.dataset.sgddApi ?? '',
		nonce: block.dataset.sgddNonce,
	};
}

/**
 * Calls an endpoint with the signed path of the block.
 *
 * @param data   The data of the block.
 * @param params More parameters.
 */
export async function request< T >(
	data: BlockData,
	params: Record< string, string | Array< string > >
): Promise< T > {
	const url = new URL( data.api, window.location.href );
	data.base.forEach( ( id ) => url.searchParams.append( 'base[]', id ) );
	url.searchParams.set( 'signature', data.signature );
	url.searchParams.set( 'options', data.options );
	for ( const [ key, value ] of Object.entries( params ) ) {
		if ( Array.isArray( value ) ) {
			value.forEach( ( item ) =>
				url.searchParams.append( key + '[]', item )
			);
		} else {
			url.searchParams.set( key, value );
		}
	}

	const response = await fetch( url, {
		credentials: 'same-origin',
		headers: data.nonce !== undefined ? { 'X-WP-Nonce': data.nonce } : {},
	} );
	const body = ( await response.json() ) as T & { message?: string };
	if ( ! response.ok ) {
		throw new Error( body.message ?? response.statusText );
	}
	return body;
}
