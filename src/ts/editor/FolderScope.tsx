import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { FileBrowser } from './FileBrowser';

interface Props {
	label: string;
	path: Array< string >;
	folderName: string;
	onChange: ( path: Array< string >, folderName: string ) => void;
}

/**
 * Chooses the folder a block looks into: the root folder of the plugin or one of its subfolders.
 * @param root0
 * @param root0.label
 * @param root0.path
 * @param root0.folderName
 * @param root0.onChange
 */
export function FolderScope( { label, path, folderName, onChange }: Props ) {
	const [ browsing, setBrowsing ] = useState( false );

	return (
		<fieldset className="sgdd-scope">
			<legend className="sgdd-scope__label">{ label }</legend>
			<p className="sgdd-scope__folder">
				{ path.length > 0
					? folderName
					: __(
							'The whole root folder of the plugin',
							'skaut-drive-documents'
						) }
			</p>
			<div className="sgdd-scope__actions">
				<Button
					variant="secondary"
					onClick={ () => setBrowsing( true ) }
				>
					{ __( 'Choose a folder', 'skaut-drive-documents' ) }
				</Button>
				{ path.length > 0 && (
					<Button
						variant="tertiary"
						onClick={ () => onChange( [], '' ) }
					>
						{ __( 'Use the root folder', 'skaut-drive-documents' ) }
					</Button>
				) }
			</div>
			{ browsing && (
				<FileBrowser
					type="folder"
					initialPath={ path }
					onClose={ () => setBrowsing( false ) }
					onSelect={ ( item, newPath ) => {
						onChange( newPath, item.name );
						setBrowsing( false );
					} }
				/>
			) }
		</fieldset>
	);
}
