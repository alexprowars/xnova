<template>
	<ModalLink :href="href" :headers="{ Locale: $i18n.locale }" :aria-label="$t('send_message')" aria-haspopup="dialog" @error="showModalLoadError">
		<slot><SendIcon class="inline-block size-4 align-middle" aria-hidden="true" focusable="false"/></slot>
	</ModalLink>
</template>

<script setup>
	import { showModalLoadError } from '~/composables/useModals.js';
	import { ModalLink } from '@inertiaui/modal-vue';
	import SendIcon from '~/images/icons/send.svg?component';
	import { computed } from 'vue';

	const props = defineProps({
		id: { type: Number, required: true },
		quote: Number,
	});

	const href = computed(() => '/messages/write/' + props.id + (props.quote ? '?quote=' + props.quote : ''));
</script>