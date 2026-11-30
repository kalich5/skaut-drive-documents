import { Button, Notice, PanelBody, Spinner } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { errorMessage, getSharing, share } from './api';

interface Props {
	/** The path to the file or folder, starting with the root folder. */
	path: Array< string >;
	isFolder: boolean;
}

export function SharingPanel( { path, isFolder }: Props ) {
	const [ isPublic, setPublic ] = useState< boolean | null >( null );
	const [ canShare, setCanShare ] = useState( false );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState< string | null >( null );
	const key = path.join( '/' );

	useEffect( () => {
		if ( path.length === 0 ) {
			return;
		}
		let cancelled = false;
		setPublic( null );
		setError( null );
		getSharing( path )
			.then( ( response ) => {
				if ( ! cancelled ) {
					setPublic( response.public );
					setCanShare( response.canShare === true );
				}
			} )
			.catch( ( e: unknown ) => {
				if ( ! cancelled ) {
					setError( errorMessage( e ) );
				}
			} );
		return () => {
			cancelled = true;
		};
		// The path is compared by its content.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ key ] );

	if ( path.length === 0 ) {
		return null;
	}

	return (
		<PanelBody
			title={ __( 'Sharing', 'skaut-drive-documents' ) }
			initialOpen={ isPublic === false }
		>
			{ error !== null && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			{ isPublic === null && error === null && <Spinner /> }
			{ isPublic === true && (
				<p className="sgdd-sharing sgdd-sharing--public">
					{ isFolder
						? __(
								'Anyone with the link can view this folder.',
								'skaut-drive-documents'
							)
						: __(
								'Anyone with the link can view this file.',
								'skaut-drive-documents'
							) }
				</p>
			) }
			{ isPublic === false && (
				<>
					<Notice status="warning" isDismissible={ false }>
						{ isFolder
							? __(
									'The folder is not shared publicly. Visitors of the website will see the list of files, but they won’t be able to open them.',
									'skaut-drive-documents'
								)
							: __(
									'The file is not shared publicly. Visitors of the website won’t be able to see it.',
									'skaut-drive-documents'
								) }
					</Notice>
					{ canShare && (
						<Button
							variant="secondary"
							isBusy={ busy }
							disabled={ busy }
							onClick={ () => {
								setBusy( true );
								setError( null );
								share( path )
									.then( () => setPublic( true ) )
									.catch( ( e: unknown ) =>
										setError( errorMessage( e ) )
									)
									.finally( () => setBusy( false ) );
							} }
						>
							{ isFolder
								? __(
										'Share the folder and its files with anyone with the link',
										'skaut-drive-documents'
									)
								: __(
										'Share with anyone with the link',
										'skaut-drive-documents'
									) }
						</Button>
					) }
				</>
			) }
		</PanelBody>
	);
}
