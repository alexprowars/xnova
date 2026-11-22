<template>
	<a :href="href" :aria-label="$t('send_message')" aria-haspopup="dialog" @click="open">
		<slot><SendIcon class="inline-block size-4 align-middle" aria-hidden="true" focusable="false"/></slot>
	</a>
</template>

<script setup>
	import SendIcon from '~/images/icons/send.svg?component';
	import { shouldIntercept } from '@inertiajs/core';
	import { computed } from 'vue';
	import { useI18n } from 'vue-i18n';
	import { openPopupModal } from '~/composables/useModals.js';
	import MessageDialog from './MessageDialog.vue';

	const props = defineProps({
		id: { type: Number, required: true },
		quote: Number,
	});

	const href = computed(() => '/messages/write/' + props.id + (props.quote ? '?quote=' + props.quote : ''));
	const { t } = useI18n();

	function open(event) {
		if (!shouldIntercept(event)) {
			return;
		}

		event.preventDefault();

		openPopupModal(MessageDialog, {
			href: href.value
		}, {
			title: t('pages.messages.form.title')
		});
	}
</script>
