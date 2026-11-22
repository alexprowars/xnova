<template>
	<a :href="href" aria-haspopup="dialog" @click="open"><slot/></a>
</template>

<script setup>
	import { shouldIntercept } from '@inertiajs/core';
	import { computed } from 'vue';
	import { useI18n } from 'vue-i18n';
	import { openPopupModal } from '~/composables/useModals.js';
	import InfoDialog from './InfoDialog.vue';

	const props = defineProps({
		id: {
			type: [Number, String],
			required: true
		}
	});

	const href = computed(() => '/info/' + props.id);
	const { t } = useI18n();

	function open(event) {
		if (!shouldIntercept(event)) {
			return;
		}

		event.preventDefault();

		openPopupModal(InfoDialog, {
			href: href.value
		}, {
			title: t('tech.' + props.id)
		});
	}
</script>
