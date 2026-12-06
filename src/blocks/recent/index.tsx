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
import { update as icon } from '@wordpress/icons';
import ServerSideRender from '@wordpress/server-side-render';

import { FolderScope } from '../../ts/editor/FolderScope';
import {
	ListControls,
	type ListAttributes,
} from '../../ts/editor/ListControls';
import { NotConfigured } from '../../ts/editor/NotConfigured';
import { getSettings } from '../../ts/editor/types';
import { useBrokenThumbnails } from '../../ts/editor/useBrokenThumbnails';
import {
	VisibilityControl,
	type Visibility,
} from '../../ts/editor/VisibilityControl';
import metadata from './block.json';

import './editor.css';

type Attributes = ListAttributes & {
	path: Array< string >;
	folderName: string;
	title: string;
	days: number;
	count: number;
	visibility: Visibility;
};

function Edit( { attributes, setAttributes }: BlockEditProps< Attributes > ) {
	const blockProps = useBlockProps();
	const preview = useBrokenThumbnails();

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
				<PanelBody
					title={ __( 'Changed documents', 'skaut-drive-documents' ) }
				>
					<FolderScope
						label={ __( 'Look in', 'skaut-drive-documents' ) }
						path={ attributes.path }
						folderName={ attributes.folderName }
						onChange={ ( path, folderName ) =>
							setAttributes( { path, folderName } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Title', 'skaut-drive-documents' ) }
						value={ attributes.title }
						onChange={ ( title ) => setAttributes( { title } ) }
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Changed in the last days',
							'skaut-drive-documents'
						) }
						value={ attributes.days }
						min={ 1 }
						max={ 365 }
						onChange={ ( days ) =>
							setAttributes( { days: days ?? 30 } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Most documents shown',
							'skaut-drive-documents'
						) }
						value={ attributes.count }
						min={ 1 }
						max={ 50 }
						onChange={ ( count ) =>
							setAttributes( { count: count ?? 10 } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Display', 'skaut-drive-documents' ) }>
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
			<div ref={ preview }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						skipBlockSupportAttributes
					/>
				</Disabled>
			</div>
		</div>
	);
}

registerBlockType( metadata as unknown as BlockConfiguration< Attributes >, {
	icon,
	edit: Edit,
	save: () => null,
} );
