import { useEffect, useRef } from '@wordpress/element';

/**
 * Removes expired Google Drive thumbnails from the preview of a block in the editor, as the frontend script does on the website, so the file type badge shows.
 *
 * The error event doesn't bubble, so it is caught in the capture phase. The editor may run in an iframe, so the element is checked by its tag rather than with instanceof.
 *
 * @return A ref for the element containing the preview.
 */
export function useBrokenThumbnails() {
	const ref = useRef< HTMLDivElement >( null );

	useEffect( () => {
		const element = ref.current;
		if ( ! element ) {
			return;
		}
		const removeBroken = ( event: Event ) => {
			const target = event.target as HTMLElement | null;
			if (
				target?.tagName === 'IMG' &&
				target.closest( '.sgdd-item__thumb' )
			) {
				target.remove();
			}
		};
		element.addEventListener( 'error', removeBroken, true );
		return () => element.removeEventListener( 'error', removeBroken, true );
	} );

	return ref;
}
