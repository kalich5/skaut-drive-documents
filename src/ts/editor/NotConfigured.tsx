import { Button, Placeholder } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { getSettings } from './types';

export function NotConfigured( { icon }: { icon: JSX.Element } ) {
	const { settingsUrl } = getSettings();

	return (
		<Placeholder
			icon={ icon }
			label={ __(
				'Google Drive is not connected',
				'skaut-drive-documents'
			) }
			instructions={
				settingsUrl !== ''
					? __(
							'Connect the website to Google Drive in the plugin settings first.',
							'skaut-drive-documents'
						)
					: __(
							'Ask the administrator of the website to connect it to Google Drive.',
							'skaut-drive-documents'
						)
			}
		>
			{ settingsUrl !== '' && (
				<Button variant="primary" href={ settingsUrl } target="_blank">
					{ __( 'Open the settings', 'skaut-drive-documents' ) }
				</Button>
			) }
		</Placeholder>
	);
}
