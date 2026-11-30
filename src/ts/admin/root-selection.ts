/**
 * The selection of the root folder on the basic settings page.
 */
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import './admin.css';

interface Folder {
	id: string;
	name: string;
}

interface RootSelectionResponse {
	path: Array< Folder >;
	folders: Array< Folder >;
}

declare global {
	interface Window {
		sgddRootSelection?: { path: Array< string >; field: string };
	}
}

const config = window.sgddRootSelection;
const container = document.getElementById( 'sgdd-root-selection' );

function element< K extends keyof HTMLElementTagNameMap >(
	tag: K,
	className: string,
	text = ''
): HTMLElementTagNameMap[ K ] {
	const el = document.createElement( tag );
	el.className = className;
	el.textContent = text;
	return el;
}

function setSubmitEnabled( enabled: boolean ): void {
	const submit = document.getElementById(
		'submit'
	) as HTMLInputElement | null;
	if ( submit ) {
		submit.disabled = ! enabled;
	}
}

function render(
	root: HTMLElement,
	field: HTMLInputElement,
	path: Array< string >
): void {
	root.replaceChildren(
		element(
			'p',
			'sgdd-root-selection__loading',
			__( 'Loading…', 'skaut-drive-documents' )
		)
	);
	setSubmitEnabled( false );

	apiFetch< RootSelectionResponse >( {
		path: addQueryArgs( '/skaut-drive-documents/v1/root-selection', {
			path,
		} ),
	} )
		.then( ( response ) => {
			field.value = JSON.stringify( path );
			setSubmitEnabled( path.length > 0 );

			const breadcrumbs = element( 'nav', 'sgdd-root-selection__path' );
			breadcrumbs.setAttribute(
				'aria-label',
				__( 'Selected folder', 'skaut-drive-documents' )
			);
			const drives = element(
				'button',
				'button-link',
				__( 'Drives', 'skaut-drive-documents' )
			);
			drives.type = 'button';
			drives.addEventListener( 'click', () => render( root, field, [] ) );
			breadcrumbs.append( drives );
			response.path.forEach( ( folder, index ) => {
				breadcrumbs.append(
					element( 'span', 'sgdd-root-selection__separator', '/' )
				);
				const link = element( 'button', 'button-link', folder.name );
				link.type = 'button';
				if ( index === response.path.length - 1 ) {
					link.disabled = true;
					link.setAttribute( 'aria-current', 'location' );
				}
				link.addEventListener( 'click', () =>
					render( root, field, path.slice( 0, index + 1 ) )
				);
				breadcrumbs.append( link );
			} );

			const list = element( 'ul', 'sgdd-root-selection__list' );
			if ( response.folders.length === 0 ) {
				list.append(
					element(
						'li',
						'sgdd-root-selection__empty',
						__(
							'There are no subfolders here.',
							'skaut-drive-documents'
						)
					)
				);
			}
			response.folders.forEach( ( folder ) => {
				const item = element( 'li', '' );
				const button = element(
					'button',
					'sgdd-root-selection__folder',
					folder.name
				);
				button.type = 'button';
				button.addEventListener( 'click', () =>
					render( root, field, [ ...path, folder.id ] )
				);
				item.append( button );
				list.append( item );
			} );

			const current = response.path[ response.path.length - 1 ];
			const status = element(
				'p',
				'sgdd-root-selection__status',
				current
					? __( 'Root folder:', 'skaut-drive-documents' ) +
							' ' +
							current.name
					: __( 'Choose a drive.', 'skaut-drive-documents' )
			);

			root.replaceChildren( breadcrumbs, list, status );
		} )
		.catch( ( error: { message?: string } ) => {
			const notice = element( 'div', 'notice notice-error inline' );
			notice.append(
				element( 'p', '', error.message ?? String( error ) )
			);
			if ( path.length > 0 ) {
				const reset = element(
					'button',
					'button',
					__(
						'Start from the list of drives',
						'skaut-drive-documents'
					)
				);
				reset.type = 'button';
				reset.addEventListener( 'click', () =>
					render( root, field, [] )
				);
				notice.append( reset );
			}
			root.replaceChildren( notice );
		} );
}

if ( config && container ) {
	const field = document.getElementById(
		config.field
	) as HTMLInputElement | null;
	if ( field ) {
		render( container, field, config.path );
	}
}
