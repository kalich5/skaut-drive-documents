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
	Notice,
	PanelBody,
	Placeholder,
	SelectControl,
	TextControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { table as icon } from '@wordpress/icons';
import ServerSideRender from '@wordpress/server-side-render';

import { errorMessage, getSheets } from '../../ts/editor/api';
import { kindOf } from '../../ts/editor/Badge';
import { FileBrowser } from '../../ts/editor/FileBrowser';
import { NotConfigured } from '../../ts/editor/NotConfigured';
import { SharingPanel } from '../../ts/editor/SharingPanel';
import { getSettings, type DriveItem } from '../../ts/editor/types';
import {
	VisibilityControl,
	type Visibility,
} from '../../ts/editor/VisibilityControl';
import metadata from './block.json';

import './editor.css';

type Attributes = {
	fileId: string;
	fileName: string;
	mimeType: string;
	path: Array< string >;
	sheet: string;
	headerRow: boolean;
	keepColors: boolean;
	showSheetNames: boolean;
	showTitle: boolean;
	showSource: boolean;
	maxHeight: string;
	visibility: Visibility;
};

function useSheets( path: Array< string >, enabled: boolean ) {
	const [ sheets, setSheets ] = useState< Array< string > >( [] );
	const [ error, setError ] = useState< string | null >( null );
	const key = path.join( '/' );

	useEffect( () => {
		if ( ! enabled || path.length === 0 ) {
			return;
		}
		let cancelled = false;
		getSheets( path )
			.then( ( response ) => {
				if ( ! cancelled ) {
					setSheets( response.sheets );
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
	}, [ key, enabled ] );

	return { sheets, error };
}

function Edit( { attributes, setAttributes }: BlockEditProps< Attributes > ) {
	const [ browsing, setBrowsing ] = useState( false );
	const blockProps = useBlockProps();
	const kind = kindOf( attributes.mimeType );
	const isSheet = kind === 'gsheet';
	// Other files are shown as an embedded preview, which only works when the file is shared.
	const isPreview = ! [ 'gdoc', 'gsheet' ].includes( kind );
	const { sheets, error } = useSheets( attributes.path, isSheet );

	if ( ! getSettings().authorized ) {
		return (
			<div { ...blockProps }>
				<NotConfigured icon={ icon } />
			</div>
		);
	}

	const browser = browsing && (
		<FileBrowser
			type="file"
			kinds={ [ 'gdoc', 'gsheet' ] }
			initialPath={ attributes.path.slice( 0, -1 ) }
			onClose={ () => setBrowsing( false ) }
			onSelect={ ( item, path ) => {
				const file = item as DriveItem;
				setAttributes( {
					fileId: file.id,
					fileName: file.name,
					mimeType: file.mimeType,
					path,
					sheet: '',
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
					label={ __(
						'Drive document content',
						'skaut-drive-documents'
					) }
					instructions={ __(
						'Show the content of a Google Docs document or a Google Sheets spreadsheet directly in the page, read-only, in the style of the website.',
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
					{ isSheet && error !== null && (
						<Notice status="error" isDismissible={ false }>
							{ error }
						</Notice>
					) }
					{ isSheet && (
						<SelectControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Sheet', 'skaut-drive-documents' ) }
							value={ attributes.sheet }
							options={ [
								{
									label: __(
										'All sheets',
										'skaut-drive-documents'
									),
									value: '',
								},
								...sheets.map( ( sheet ) => ( {
									label: sheet,
									value: sheet,
								} ) ),
							] }
							onChange={ ( sheet ) => setAttributes( { sheet } ) }
						/>
					) }
					{ isSheet && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'The first row is a header',
								'skaut-drive-documents'
							) }
							checked={ attributes.headerRow }
							onChange={ ( headerRow ) =>
								setAttributes( { headerRow } )
							}
						/>
					) }
					{ isSheet && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Keep the colours of the spreadsheet',
								'skaut-drive-documents'
							) }
							help={ __(
								'The background and text colours of the cells. When turned off, the table takes the colours of the website.',
								'skaut-drive-documents'
							) }
							checked={ attributes.keepColors }
							onChange={ ( keepColors ) =>
								setAttributes( { keepColors } )
							}
						/>
					) }
					{ isSheet && attributes.sheet === '' && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Show the names of the sheets',
								'skaut-drive-documents'
							) }
							checked={ attributes.showSheetNames }
							onChange={ ( showSheetNames ) =>
								setAttributes( { showSheetNames } )
							}
						/>
					) }
					{ isSheet && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Maximum height',
								'skaut-drive-documents'
							) }
							value={ attributes.maxHeight }
							help={ __(
								'E.g. 600px. Longer tables can be scrolled. Leave empty to show the whole table.',
								'skaut-drive-documents'
							) }
							onChange={ ( maxHeight ) =>
								setAttributes( { maxHeight } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the name of the document',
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
							'Show a link to Google Drive',
							'skaut-drive-documents'
						) }
						checked={ attributes.showSource }
						onChange={ ( showSource ) =>
							setAttributes( { showSource } )
						}
					/>
					<p className="components-base-control__help">
						{ __(
							'The content is loaded from Google Drive and updated after the cache expires (see the advanced settings of the plugin). The document doesn’t need to be shared publicly.',
							'skaut-drive-documents'
						) }
					</p>
				</PanelBody>
				{ isPreview &&
					attributes.visibility === 'public' &&
					attributes.path.length > 0 && (
						<SharingPanel
							path={ attributes.path }
							isFolder={ false }
						/>
					) }
				<PanelBody title={ __( 'Access', 'skaut-drive-documents' ) }>
					<VisibilityControl
						value={ attributes.visibility }
						onChange={ ( visibility ) =>
							setAttributes( { visibility } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<Disabled>
				<ServerSideRender
					block={ metadata.name }
					attributes={ attributes }
					skipBlockSupportAttributes
				/>
			</Disabled>
			{ browser }
		</div>
	);
}

registerBlockType( metadata as unknown as BlockConfiguration< Attributes >, {
	icon,
	edit: Edit,
	save: () => null,
} );
