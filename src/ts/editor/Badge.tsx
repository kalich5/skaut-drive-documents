const LABELS: Record< string, string > = {
	gdoc: 'DOC',
	gsheet: 'SHEET',
	gslides: 'SLIDES',
	gform: 'FORM',
	gdrawing: 'DRAW',
	pdf: 'PDF',
	word: 'DOC',
	excel: 'XLS',
	powerpoint: 'PPT',
	image: 'IMG',
	video: 'VIDEO',
	audio: 'AUDIO',
	text: 'TXT',
	archive: 'ZIP',
	file: 'FILE',
};

export function Badge( { kind }: { kind: string } ) {
	return (
		<span className={ `sgdd-badge sgdd-kind-${ kind }` } aria-hidden="true">
			{ kind === 'folder' ? (
				<svg viewBox="0 0 24 24" width="20" height="20">
					<path
						fill="currentColor"
						d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8z"
					/>
				</svg>
			) : (
				( LABELS[ kind ] ?? LABELS.file )
			) }
		</span>
	);
}

export function kindOf( mimeType: string ): string {
	const kinds: Record< string, string > = {
		'application/vnd.google-apps.folder': 'folder',
		'application/vnd.google-apps.document': 'gdoc',
		'application/vnd.google-apps.spreadsheet': 'gsheet',
		'application/vnd.google-apps.presentation': 'gslides',
		'application/vnd.google-apps.form': 'gform',
		'application/vnd.google-apps.drawing': 'gdrawing',
		'application/pdf': 'pdf',
		'application/msword': 'word',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document':
			'word',
		'application/vnd.ms-excel': 'excel',
		'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet':
			'excel',
		'application/vnd.ms-powerpoint': 'powerpoint',
		'application/vnd.openxmlformats-officedocument.presentationml.presentation':
			'powerpoint',
	};
	return kinds[ mimeType ] ?? 'file';
}

export const EDITABLE_KINDS = [
	'gdoc',
	'gsheet',
	'gslides',
	'gform',
	'gdrawing',
	'word',
	'excel',
	'powerpoint',
];
