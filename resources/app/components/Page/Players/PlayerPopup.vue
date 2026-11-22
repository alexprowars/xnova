<template>
	<a :href="href" aria-haspopup="dialog" @click="open"><slot/></a>
</template>

<script setup>
	import { shouldIntercept } from '@inertiajs/core';
	import { computed } from 'vue';
	import { useI18n } from 'vue-i18n';
	import { openPopupModal } from '~/composables/useModals.js';
	import PlayerDialog from './PlayerDialog.vue';

	const props = defineProps({
		id: {
			type: [Number, String],
			required: true
		}
	});

	const href = computed(() => '/players/' + props.id);
	const { t } = useI18n();

	function open(event) {
		if (!shouldIntercept(event)) {
			return;
		}

		event.preventDefault();

		openPopupModal(PlayerDialog, {
			href: href.value
		}, {
			title: t('pages.players.meta_info_title')
		});
	}
</script>
