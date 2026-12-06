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
	SelectControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { category as icon } from '@wordpress/icons';
import ServerSideRender from '@wordpress/server-side-render';

import { FileBrowser } from '../../ts/editor/FileBrowser';
import { NotConfigured } from '../../ts/editor/NotConfigured';
import { SharingPanel } from '../../ts/editor/SharingPanel';
import {
	ListControls,
	type ListAttributes,
} from '../../ts/editor/ListControls';
import { getSettings } from '../../ts/editor/types';
import { useBrokenThumbnails } from '../../ts/editor/useBrokenThumbnails';
import {
	VisibilityControl,
	type Visibility,
} from '../../ts/editor/VisibilityControl';
import metadata from './block.json';

import './editor.css';

type Attributes = ListAttributes & {
	folderId: string;
	folderName: string;
	path: Array< string >;
	orderBy: string;
	showTitle: boolean;
	showSubfolders: boolean;
	navigateSubfolders: boolean;
	visibility: Visibility;
};

function Edit( { attributes, setAttributes }: BlockEditProps< Attributes > ) {
	const [ browsing, setBrowsing ] = useState( false );
	const preview = useBrokenThumbnails();
	const blockProps = useBlockProps();
	const settings = getSettings();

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
					<ListControls
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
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
					{ attributes.showSubfolders && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Open subfolders on the page',
								'skaut-drive-documents'
							) }
							help={ __(
								'Visitors browse the subfolders in the block, with a path to go back. When turned off, subfolders open in Google Drive.',
								'skaut-drive-documents'
							) }
							checked={ attributes.navigateSubfolders }
							onChange={ ( navigateSubfolders ) =>
								setAttributes( { navigateSubfolders } )
							}
						/>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Access', 'skaut-drive-documents' ) }>
					<VisibilityControl
						value={ attributes.visibility }
						onChange={ ( visibility ) =>
							setAttributes( { visibility } )
						}
					/>
				</PanelBody>
				{ attributes.visibility === 'public' && (
					<SharingPanel path={ attributes.path } isFolder />
				) }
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
