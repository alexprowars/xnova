<template>
	<ModalLink :href="'/players/' + id" :headers="{ Locale: $i18n.locale }" aria-haspopup="dialog" @error="showModalLoadError">
		<slot/>
	</ModalLink>
</template>

<script setup>
	import { showModalLoadError } from '~/composables/useModals.js';
	import { ModalLink } from '@inertiaui/modal-vue';

	defineProps({
		id: {
			type: [Number, String],
			required: true
		}
	});
</script>