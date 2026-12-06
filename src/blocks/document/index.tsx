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
	PanelBody,
	Placeholder,
	SelectControl,
	TextControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { page as icon } from '@wordpress/icons';
import ServerSideRender from '@wordpress/server-side-render';

import { EDITABLE_KINDS, kindOf } from '../../ts/editor/Badge';
import { FileBrowser } from '../../ts/editor/FileBrowser';
import { NotConfigured } from '../../ts/editor/NotConfigured';
import { SharingPanel } from '../../ts/editor/SharingPanel';
import { getSettings, type DriveItem } from '../../ts/editor/types';
import {
	VisibilityControl,
	type Visibility,
} from '../../ts/editor/VisibilityControl';
import metadata from './block.json';

import '../../css/style.css';
import './editor.css';

type Attributes = {
	fileId: string;
	fileName: string;
	mimeType: string;
	path: Array< string >;
	mode: 'preview' | 'edit' | 'link';
	height: string;
	showHeader: boolean;
	showOpen: boolean;
	showDownload: boolean;
	showEdit: boolean;
	visibility: Visibility;
};

function Edit( { attributes, setAttributes }: BlockEditProps< Attributes > ) {
	const [ browsing, setBrowsing ] = useState( false );
	const blockProps = useBlockProps();
	const settings = getSettings();
	const editable = EDITABLE_KINDS.includes( kindOf( attributes.mimeType ) );

	if ( ! settings.authorized ) {
		return (
			<div { ...blockProps }>
				<NotConfigured icon={ icon } />
			</div>
		);
	}

	const browser = browsing && (
		<FileBrowser
			type="file"
			initialPath={ attributes.path.slice( 0, -1 ) }
			onClose={ () => setBrowsing( false ) }
			onSelect={ ( item, path ) => {
				const file = item as DriveItem;
				setAttributes( {
					fileId: file.id,
					fileName: file.name,
					mimeType: file.mimeType,
					path,
				} );
				setBrowsing( false );
			} }
		/>
	);

	if ( attributes.fileId === '' ) {
		return (
			<div { ...blockProps }>
				<Placeholder
					icon={ icon }
					label={ __( 'Drive document', 'skaut-drive-documents' ) }
					instructions={ __(
						'Show a PDF, Word, Excel, PowerPoint or a Google Docs, Sheets or Slides file from Google Drive.',
						'skaut-drive-documents'
					) }
				>
					<Button
						variant="primary"
						onClick={ () => setBrowsing( true ) }
					>
						{ __(
							'Choose from Google Drive',
							'skaut-drive-documents'
						) }
					</Button>
				</Placeholder>
				{ browser }
			</div>
		);
	}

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
						label={ __( 'Show as', 'skaut-drive-documents' ) }
						value={ attributes.mode }
						options={ [
							{
								label: __(
									'Embedded preview',
									'skaut-drive-documents'
								),
								value: 'preview',
							},
							...( editable
								? [
										{
											label: __(
												'Embedded editor',
												'skaut-drive-documents'
											),
											value: 'edit',
										},
									]
								: [] ),
							{
								label: __(
									'Link only',
									'skaut-drive-documents'
								),
								value: 'link',
							},
						] }
						onChange={ ( mode ) =>
							setAttributes( {
								mode: mode as Attributes[ 'mode' ],
							} )
						}
						help={
							attributes.mode === 'edit'
								? __(
										'Only visitors signed in to a Google account with edit access to the document can edit it. Others see it read-only or are asked to sign in.',
										'skaut-drive-documents'
									)
								: undefined
						}
					/>
					{ attributes.mode !== 'link' && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Height', 'skaut-drive-documents' ) }
							value={ attributes.height }
							placeholder={ settings.embedHeight }
							help={ __(
								'E.g. 640px or 80vh. Leave empty for the default.',
								'skaut-drive-documents'
							) }
							onChange={ ( height ) =>
								setAttributes( { height } )
							}
						/>
					) }
					{ attributes.mode !== 'link' && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Show the header with the name',
								'skaut-drive-documents'
							) }
							checked={ attributes.showHeader }
							onChange={ ( showHeader ) =>
								setAttributes( { showHeader } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the “Open” button',
							'skaut-drive-documents'
						) }
						checked={ attributes.showOpen }
						onChange={ ( showOpen ) =>
							setAttributes( { showOpen } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the “Download” button',
							'skaut-drive-documents'
						) }
						checked={ attributes.showDownload }
						onChange={ ( showDownload ) =>
							setAttributes( { showDownload } )
						}
					/>
					{ editable && attributes.mode !== 'edit' && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Show the “Edit in Google” button',
								'skaut-drive-documents'
							) }
							help={ __(
								'For visitors who have edit access to the document in Google Drive.',
								'skaut-drive-documents'
							) }
							checked={ attributes.showEdit }
							onChange={ ( showEdit ) =>
								setAttributes( { showEdit } )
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
					<SharingPanel path={ attributes.path } isFolder={ false } />
				) }
			</InspectorControls>
			<ServerSideRender
				block={ metadata.name }
				attributes={ attributes }
				skipBlockSupportAttributes
			/>
			{ browser }
		</div>
	);
}

registerBlockType( metadata as unknown as BlockConfiguration< Attributes >, {
	icon,
	edit: Edit,
	save: () => null,
} );
