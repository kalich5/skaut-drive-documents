import {
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	registerBlockType,
	type BlockConfiguration,
	type BlockEditProps,
} from '@wordpress/blocks';
import {
	Button,
	Disabled,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { category as icon } from '@wordpress/icons';
import ServerSideRender from '@wordpress/server-side-render';

import { FileBrowser } from '../../ts/editor/FileBrowser';
import { NotConfigured } from '../../ts/editor/NotConfigured';
import { SharingPanel } from '../../ts/editor/SharingPanel';
import { getSettings } from '../../ts/editor/types';
import metadata from './block.json';

import './editor.css';

type Attributes = {
	folderId: string;
	folderName: string;
	path: Array< string >;
	layout: '' | 'list' | 'grid';
	orderBy: string;
	columns: number;
	openMode: 'preview' | 'drive';
	showTitle: boolean;
	showSubfolders: boolean;
	showDate: boolean;
	showSize: boolean;
	showDownload: boolean;
};

function Edit( { attributes, setAttributes }: BlockEditProps< Attributes > ) {
	const [ browsing, setBrowsing ] = useState( false );
	const preview = useRef< HTMLDivElement >( null );

	// Thumbnails from Google Drive expire. As on the frontend (see view.ts), a broken one is removed to show the file type badge. The error event doesn't bubble, so it is caught in the capture phase.
	useEffect( () => {
		const element = preview.current;
		if ( ! element ) {
			return;
		}
		// The editor may run in an iframe, so the element is checked by its tag rather than with instanceof.
		const removeBroken = ( event: Event ) => {
			const target = event.target as HTMLElement | null;
			if (
				target?.tagName === 'IMG' &&
				target.closest( '.sgdd-item__thumb' )
			) {
				target.remove();
			}
		};
		element.addEventListener( 'error', removeBroken, true );
		return () => element.removeEventListener( 'error', removeBroken, true );
	} );
	const blockProps = useBlockProps();
	const settings = getSettings();
	const layout =
		attributes.layout === '' ? settings.folderLayout : attributes.layout;

	if ( ! settings.authorized ) {
		return (
			<div { ...blockProps }>
				<NotConfigured icon={ icon } />
			</div>
		);
	}

	const browser = browsing && (
		<FileBrowser
			type="folder"
			initialPath={ attributes.path }
			onClose={ () => setBrowsing( false ) }
			onSelect={ ( item, path ) => {
				setAttributes( {
					folderId: item.id,
					folderName: item.name,
					path,
				} );
				setBrowsing( false );
			} }
		/>
	);

	if ( attributes.folderId === '' ) {
		return (
			<div { ...blockProps }>
				<Placeholder
					icon={ icon }
					label={ __( 'Drive folder', 'skaut-drive-documents' ) }
					instructions={ __(
						'Show the files of a Google Drive folder as a list or a grid, with previews.',
						'skaut-drive-documents'
					) }
				>
					<Button
						variant="primary"
						onClick={ () => setBrowsing( true ) }
					>
						{ __( 'Choose a folder', 'skaut-drive-documents' ) }
					</Button>
				</Placeholder>
				{ browser }
			</div>
		);
	}

	const orderings = Object.entries( settings.orderings ).map(
		( [ value, label ] ) => ( { value, label } )
	);

	return (
		<div { ...blockProps }>
			<BlockControls>
				<ToolbarGroup>
					<ToolbarButton onClick={ () => setBrowsing( true ) }>
						{ __( 'Replace', 'skaut-drive-documents' ) }
					</ToolbarButton>
				</ToolbarGroup>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Display', 'skaut-drive-documents' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'skaut-drive-documents' ) }
						value={ attributes.layout }
						options={ [
							{
								label: __( 'Default', 'skaut-drive-documents' ),
								value: '',
							},
							{
								label: __( 'List', 'skaut-drive-documents' ),
								value: 'list',
							},
							{
								label: __( 'Grid', 'skaut-drive-documents' ),
								value: 'grid',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( {
								layout: value as Attributes[ 'layout' ],
							} )
						}
					/>
					{ layout === 'grid' && (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Columns', 'skaut-drive-documents' ) }
							value={ attributes.columns }
							min={ 1 }
							max={ 8 }
							onChange={ ( columns ) =>
								setAttributes( { columns: columns ?? 3 } )
							}
						/>
					) }
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Order files by',
							'skaut-drive-documents'
						) }
						value={ attributes.orderBy }
						options={ [
							{
								label: __( 'Default', 'skaut-drive-documents' ),
								value: '',
							},
							...orderings,
						] }
						onChange={ ( orderBy ) => setAttributes( { orderBy } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Clicking a file',
							'skaut-drive-documents'
						) }
						value={ attributes.openMode }
						options={ [
							{
								label: __(
									'Shows a preview on the page',
									'skaut-drive-documents'
								),
								value: 'preview',
							},
							{
								label: __(
									'Opens it in Google Drive',
									'skaut-drive-documents'
								),
								value: 'drive',
							},
						] }
						onChange={ ( openMode ) =>
							setAttributes( {
								openMode: openMode as Attributes[ 'openMode' ],
							} )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the folder name',
							'skaut-drive-documents'
						) }
						checked={ attributes.showTitle }
						onChange={ ( showTitle ) =>
							setAttributes( { showTitle } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show subfolders',
							'skaut-drive-documents'
						) }
						checked={ attributes.showSubfolders }
						onChange={ ( showSubfolders ) =>
							setAttributes( { showSubfolders } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the date of the last change',
							'skaut-drive-documents'
						) }
						checked={ attributes.showDate }
						onChange={ ( showDate ) =>
							setAttributes( { showDate } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the file size',
							'skaut-drive-documents'
						) }
						checked={ attributes.showSize }
						onChange={ ( showSize ) =>
							setAttributes( { showSize } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show download buttons',
							'skaut-drive-documents'
						) }
						checked={ attributes.showDownload }
						onChange={ ( showDownload ) =>
							setAttributes( { showDownload } )
						}
					/>
				</PanelBody>
				<SharingPanel path={ attributes.path } isFolder />
			</InspectorControls>
			<div ref={ preview }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						skipBlockSupportAttributes
					/>
				</Disabled>
			</div>
			{ browser }
		</div>
	);
}

registerBlockType( metadata as unknown as BlockConfiguration< Attributes >, {
	icon,
	edit: Edit,
	save: () => null,
} );
