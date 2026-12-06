import {
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { getSettings } from './types';

export type ListAttributes = {
	layout: '' | 'list' | 'grid';
	columns: number;
	openMode: 'preview' | 'drive';
	showDate: boolean;
	showSize: boolean;
	showDownload: boolean;
};

interface Props {
	attributes: ListAttributes;
	setAttributes: ( attributes: Partial< ListAttributes > ) => void;
}

/**
 * The display options of a list of files, shared by the folder, search and recent changes blocks.
 * @param root0
 * @param root0.attributes
 * @param root0.setAttributes
 */
export function ListControls( { attributes, setAttributes }: Props ) {
	const layout =
		attributes.layout === ''
			? getSettings().folderLayout
			: attributes.layout;

	return (
		<>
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
						layout: value as ListAttributes[ 'layout' ],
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
				label={ __( 'Clicking a file', 'skaut-drive-documents' ) }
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
							'Opens it in a new tab',
							'skaut-drive-documents'
						),
						value: 'drive',
					},
				] }
				onChange={ ( openMode ) =>
					setAttributes( {
						openMode: openMode as ListAttributes[ 'openMode' ],
					} )
				}
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Show the date of the last change',
					'skaut-drive-documents'
				) }
				checked={ attributes.showDate }
				onChange={ ( showDate ) => setAttributes( { showDate } ) }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Show the file size', 'skaut-drive-documents' ) }
				checked={ attributes.showSize }
				onChange={ ( showSize ) => setAttributes( { showSize } ) }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Show download buttons', 'skaut-drive-documents' ) }
				checked={ attributes.showDownload }
				onChange={ ( showDownload ) =>
					setAttributes( { showDownload } )
				}
			/>
		</>
	);
}
