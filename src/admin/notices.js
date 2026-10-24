/**
 * Snackbar notices through the core notices store.
 */
import { useDispatch, useSelect } from '@wordpress/data';
import { SnackbarList } from '@wordpress/components';
import { store as noticesStore } from '@wordpress/notices';

const CONTEXT = 'kayce-dr';

export function useToast() {
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( noticesStore );
	return {
		success: ( message, actions ) =>
			createSuccessNotice( message, {
				type: 'snackbar',
				context: CONTEXT,
				actions,
			} ),
		error: ( message ) =>
			createErrorNotice( message, {
				type: 'snackbar',
				context: CONTEXT,
				explicitDismiss: true,
			} ),
	};
}

export function Snackbars() {
	const notices = useSelect(
		( select ) =>
			select( noticesStore )
				.getNotices( CONTEXT )
				.filter( ( n ) => n.type === 'snackbar' ),
		[]
	);
	const { removeNotice } = useDispatch( noticesStore );
	return (
		<SnackbarList
			className="kdr-snackbars"
			notices={ notices }
			onRemove={ ( id ) => removeNotice( id, CONTEXT ) }
		/>
	);
}
