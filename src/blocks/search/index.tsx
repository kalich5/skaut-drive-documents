import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	registerBlockType,
	type BlockConfiguration,
	type BlockEditProps,
} from '@wordpress/blocks';
import {
	Disabled,
	PanelBody,
	RangeControl,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { search as icon } from '@wordpress/icons';
import ServerSideRender from '@wordpress/server-side-render';

import { FolderScope } from '../../ts/editor/FolderScope';
import {
	ListControls,
	type ListAttributes,
} from '../../ts/editor/ListControls';
import { NotConfigured } from '../../ts/editor/NotConfigured';
import { getSettings } from '../../ts/editor/types';
import {
	VisibilityControl,
	type Visibility,
} from '../../ts/editor/VisibilityControl';
import metadata from './block.json';

import './editor.css';

type Attributes = ListAttributes & {
	path: Array< string >;
	folderName: string;
	placeholder: string;
	limit: number;
	visibility: Visibility;
};

function Edit( { attributes, setAttributes }: BlockEditProps< Attributes > ) {
	const blockProps = useBlockProps();

	if ( ! getSettings().authorized ) {
		return (
			<div { ...blockProps }>
				<NotConfigured icon={ icon } />
			</div>
		);
	}

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Search', 'skaut-drive-documents' ) }>
					<FolderScope
						label={ __( 'Search in', 'skaut-drive-documents' ) }
						path={ attributes.path }
						folderName={ attributes.folderName }
						onChange={ ( path, folderName ) =>
							setAttributes( { path, folderName } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Text in the search field',
							'skaut-drive-documents'
						) }
						value={ attributes.placeholder }
						placeholder={ __(
							'Search documents…',
							'skaut-drive-documents'
						) }
						onChange={ ( placeholder ) =>
							setAttributes( { placeholder } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Most results shown',
							'skaut-drive-documents'
						) }
						value={ attributes.limit }
						min={ 1 }
						max={ 50 }
						onChange={ ( limit ) =>
							setAttributes( { limit: limit ?? 10 } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Results', 'skaut-drive-documents' ) }>
					<ListControls
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
				</PanelBody>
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
		</div>
	);
}

registerBlockType( metadata as unknown as BlockConfiguration< Attributes >, {
	icon,
	edit: Edit,
	save: () => null,
} );
