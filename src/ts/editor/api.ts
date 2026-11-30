import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

import { getSettings } from './types';
import type { BrowseResponse, SharingResponse } from './types';

function url( endpoint: string, path: Array< string > ): string {
	return addQueryArgs( getSettings().restPath + endpoint, { path } );
}

export function browse( path: Array< string > ): Promise< BrowseResponse > {
	return apiFetch< BrowseResponse >( { path: url( '/browse', path ) } );
}

export function getSharing(
	path: Array< string >
): Promise< SharingResponse > {
	return apiFetch< SharingResponse >( { path: url( '/sharing', path ) } );
}

export function share( path: Array< string > ): Promise< SharingResponse > {
	return apiFetch< SharingResponse >( {
		path: getSettings().restPath + '/sharing',
		method: 'POST',
		data: { path },
	} );
}

export function errorMessage( error: unknown ): string {
	if (
		typeof error === 'object' &&
		error !== null &&
		'message' in error &&
		typeof ( error as { message: unknown } ).message === 'string'
	) {
		return ( error as { message: string } ).message;
	}
	return String( error );
}

export function getSheets(
	path: Array< string >
): Promise< { sheets: Array< string > } > {
	return apiFetch< { sheets: Array< string > } >( {
		path: url( '/sheets', path ),
	} );
}
