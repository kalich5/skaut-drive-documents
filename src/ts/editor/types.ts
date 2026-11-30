export interface DriveItem {
	id: string;
	name: string;
	mimeType: string;
	modifiedTime: string;
	size: number | null;
	thumbnailLink: string;
	kind: string;
	isFolder: boolean;
}

export interface PathItem {
	id: string;
	name: string;
}

export interface BrowseResponse {
	path: Array< PathItem >;
	items: Array< DriveItem >;
}

export interface SharingResponse {
	public: boolean;
	canShare?: boolean;
	count?: number;
}

export interface EditorSettings {
	authorized: boolean;
	settingsUrl: string;
	restPath: string;
	rootId: string;
	embedHeight: string;
	folderLayout: string;
	orderBy: string;
	orderings: Record< string, string >;
}

declare global {
	interface Window {
		sgddEditor?: EditorSettings;
	}
}

export function getSettings(): EditorSettings {
	return (
		window.sgddEditor ?? {
			authorized: false,
			settingsUrl: '',
			restPath: '/skaut-drive-documents/v1',
			rootId: '',
			embedHeight: '640px',
			folderLayout: 'list',
			orderBy: 'name_asc',
			orderings: {},
		}
	);
}
