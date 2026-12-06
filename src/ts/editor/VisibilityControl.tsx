import { Notice, SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

export type Visibility = 'public' | 'logged-in';

interface Props {
	value: Visibility;
	onChange: ( value: Visibility ) => void;
}

/**
 * Chooses who can see a block: everybody or only logged-in users.
 * @param root0
 * @param root0.value
 * @param root0.onChange
 */
export function VisibilityControl( { value, onChange }: Props ) {
	return (
		<>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Who can see it', 'skaut-drive-documents' ) }
				value={ value }
				options={ [
					{
						label: __( 'Everybody', 'skaut-drive-documents' ),
						value: 'public',
					},
					{
						label: __(
							'Only logged-in users',
							'skaut-drive-documents'
						),
						value: 'logged-in',
					},
				] }
				onChange={ ( visibility ) =>
					onChange( visibility as Visibility )
				}
			/>
			{ value === 'logged-in' && (
				<Notice status="info" isDismissible={ false }>
					{ __(
						'Visitors who aren’t logged in see a link to log in. The files are sent through the website, so they don’t need to be shared in Google Drive.',
						'skaut-drive-documents'
					) }
				</Notice>
			) }
		</>
	);
}
