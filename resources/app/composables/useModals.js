import { visitModal } from '@inertiaui/modal-vue';
import { useErrorNotification } from '~/composables/useToast.js';
import i18n from '~/i18n.js';
import Confirm from '~/components/Dialogs/Confirm.vue';

export function openConfirmModal(title, content, buttons) {
	return visitModal(Confirm, {
		props: { title, content, buttons },
	});
}

export function showModalLoadError() {
	useErrorNotification(i18n.global.t('dialogs.load_error'));
}
