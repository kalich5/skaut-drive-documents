import {
	Button,
	Modal,
	Notice,
	SearchControl,
	Spinner,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { browse, errorMessage } from './api';
import { Badge } from './Badge';
import type { DriveItem, PathItem } from './types';

interface Props {
	/** Whether a file or a folder is being chosen. */
	type: 'file' | 'folder';
	/** The path to open first, starting with the root folder. */
	initialPath: Array< string >;
	/** The kinds of files which can be chosen, all if not set. */
	kinds?: Array< string >;
	onSelect: ( item: DriveItem | PathItem, path: Array< string > ) => void;
	onClose: () => void;
}

export function FileBrowser( {
	type,
	initialPath,
	kinds,
	onSelect,
	onClose,
}: Props ) {
	const [ path, setPath ] = useState< Array< string > >( initialPath );
	const [ breadcrumbs, setBreadcrumbs ] = useState< Array< PathItem > >( [] );
	const [ items, setItems ] = useState< Array< DriveItem > | null >( null );
	const [ error, setError ] = useState< string | null >( null );
	// Kept while the root folder is shown in place of a folder which couldn't be opened, until the user moves on.
	const [ fallback, setFallback ] = useState< string | null >( null );
	const [ search, setSearch ] = useState( '' );

	const navigate = ( newPath: Array< string > ) => {
		setFallback( null );
		setPath( newPath );
	};

	useEffect( () => {
		let cancelled = false;
		setItems( null );
		setError( null );
		browse( path )
			.then( ( response ) => {
				if ( cancelled ) {
					return;
				}
				setBreadcrumbs( response.path );
				setItems( response.items );
			} )
			.catch( ( e: unknown ) => {
				if ( cancelled ) {
					return;
				}
				if ( path.length > 0 ) {
					// The saved folder may have been moved or deleted, start from the root folder. The error is shown as a notice that the next load doesn't clear.
					setFallback( errorMessage( e ) );
					setPath( [] );
					return;
				}
				setError( errorMessage( e ) );
			} );
		return () => {
			cancelled = true;
		};
	}, [ path ] );

	const visibleItems = ( items ?? [] ).filter(
		( item ) =>
			( item.isFolder ||
				( type === 'file' &&
					( kinds === undefined ||
						kinds.includes( item.kind ) ) ) ) &&
			item.name.toLowerCase().includes( search.toLowerCase() )
	);
	const currentPath = breadcrumbs.map( ( crumb ) => crumb.id );
	const current = breadcrumbs[ breadcrumbs.length - 1 ];

	return (
		<Modal
			className="sgdd-browser"
			title={
				type === 'file'
					? __(
							'Choose a file from Google Drive',
							'skaut-drive-documents'
						)
					: __(
							'Choose a folder from Google Drive',
							'skaut-drive-documents'
						)
			}
			onRequestClose={ onClose }
			size="large"
		>
			<nav
				className="sgdd-browser__breadcrumbs"
				aria-label={ __( 'Folder path', 'skaut-drive-documents' ) }
			>
				{ breadcrumbs.map( ( crumb, index ) => (
					<span key={ crumb.id }>
						{ index > 0 && (
							<span className="sgdd-browser__separator">/</span>
						) }
						<Button
							variant="link"
							disabled={ index === breadcrumbs.length - 1 }
							onClick={ () =>
								navigate( currentPath.slice( 0, index + 1 ) )
							}
						>
							{ crumb.name }
						</Button>
					</span>
				) ) }
			</nav>
			<SearchControl
				__nextHasNoMarginBottom
				value={ search }
				onChange={ setSearch }
				label={ __( 'Search in this folder', 'skaut-drive-documents' ) }
				placeholder={ __(
					'Search in this folder',
					'skaut-drive-documents'
				) }
			/>
			{ fallback !== null && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'The previously chosen folder couldn’t be opened, so the root folder is shown instead.',
						'skaut-drive-documents'
					) }{ ' ' }
					{ fallback }
				</Notice>
			) }
			{ error !== null && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			{ items === null && error === null && (
				<div className="sgdd-browser__loading">
					<Spinner />
				</div>
			) }
			{ items !== null && (
				<ul className="sgdd-browser__list">
					{ visibleItems.length === 0 && (
						<li className="sgdd-browser__empty">
							{ type === 'file'
								? __(
										'There are no files here.',
										'skaut-drive-documents'
									)
								: __(
										'There are no subfolders here.',
										'skaut-drive-documents'
									) }
						</li>
					) }
					{ visibleItems.map( ( item ) => (
						<li key={ item.id }>
							<button
								type="button"
								className="sgdd-browser__item"
								onClick={ () => {
									if ( item.isFolder ) {
										setSearch( '' );
										navigate( [ ...currentPath, item.id ] );
									} else {
										onSelect( item, [
											...currentPath,
											item.id,
										] );
									}
								} }
							>
								<Badge kind={ item.kind } />
								<span className="sgdd-browser__name">
									{ item.name }
								</span>
								{ item.isFolder && (
									<span
										className="sgdd-browser__chevron"
										aria-hidden="true"
									>
										›
									</span>
								) }
							</button>
						</li>
					) ) }
				</ul>
			) }
			{ type === 'folder' && current !== undefined && (
				<div className="sgdd-browser__footer">
					<Button
						variant="primary"
						onClick={ () => onSelect( current, currentPath ) }
					>
						{ sprintf(
							/* translators: %s: The name of a folder */
							__( 'Choose “%s”', 'skaut-drive-documents' ),
							current.name
						) }
					</Button>
				</div>
			) }
		</Modal>
	);
}
