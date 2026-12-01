import {
	store as blockEditorStore,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	createBlock,
	registerBlockType,
	type BlockConfiguration,
	type BlockEditProps,
} from '@wordpress/blocks';
import { Button, Disabled, Notice } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { page as icon } from '@wordpress/icons';
import ServerSideRender from '@wordpress/server-side-render';

import { getSettings } from '../../ts/editor/types';
import metadata from './block.json';

type Attributes = {
	idsPath: Array< string >;
	fileId: string;
	folderId: string;
	embedWidth?: string;
	embedHeight?: string;
	listWidth?: string;
	gridCols?: number;
	folderType?: string;
	orderBy?: string;
};

/**
 * Converts a path of version 1 to a path starting with the root folder, as `Legacy_Block::path()` does in PHP.
 *
 * In version 1, the path starts below the root folder. When the root folder has been moved deeper since then, the saved path may contain it, so everything up to the root folder is left out.
 *
 * @param idsPath The folder IDs saved by version 1.
 * @param rootId  The ID of the root folder.
 */
function legacyPath(
	idsPath: Array< string >,
	rootId: string
): Array< string > {
	const index = idsPath.indexOf( rootId );
	return [ rootId, ...( index >= 0 ? idsPath.slice( index + 1 ) : idsPath ) ];
}

/**
 * Converts the block of version 1 to one of the new blocks.
 *
 * The root folder of the plugin is the first item of the new paths. In version 1, the path didn't contain it.
 *
 * @param attributes The attributes of the old block.
 * @param rootId     The ID of the root folder, or an empty string if it isn't known.
 */
function convert(
	attributes: Attributes,
	rootId: string
): ReturnType< typeof createBlock > {
	const isFile =
		attributes.fileId !== '' && attributes.folderType === undefined;
	const path = rootId !== '' ? legacyPath( attributes.idsPath, rootId ) : [];

	if ( isFile ) {
		return createBlock( 'skaut-drive-documents/document', {
			fileId: attributes.fileId,
			path: path.length > 0 ? [ ...path, attributes.fileId ] : [],
			height: attributes.embedHeight ?? '',
		} );
	}

	const orderBy = attributes.orderBy ?? '';
	return createBlock( 'skaut-drive-documents/folder', {
		folderId: path[ path.length - 1 ] ?? rootId,
		path,
		layout: attributes.folderType === 'grid' ? 'grid' : 'list',
		orderBy,
		columns: attributes.gridCols ?? 3,
	} );
}

function Edit( { attributes, clientId }: BlockEditProps< Attributes > ) {
	const blockProps = useBlockProps();
	const { replaceBlock } = useDispatch( blockEditorStore );

	return (
		<div { ...blockProps }>
			<Notice status="info" isDismissible={ false }>
				{ __(
					'This block is from an older version of the plugin. Convert it to get the new features. The file name of a converted document is shown after you choose the file again.',
					'skaut-drive-documents'
				) }{ ' ' }
				<Button
					variant="secondary"
					onClick={ () =>
						void replaceBlock(
							clientId,
							convert( attributes, getSettings().rootId )
						)
					}
				>
					{ __( 'Convert', 'skaut-drive-documents' ) }
				</Button>
			</Notice>
			<Disabled>
				<ServerSideRender
					block={ metadata.name }
					attributes={ attributes }
				/>
			</Disabled>
		</div>
	);
}

registerBlockType( metadata as unknown as BlockConfiguration< Attributes >, {
	icon,
	edit: Edit,
	save: () => null,
} );
