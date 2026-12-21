<template>
	<Modal v-if="modal">
		<ModalTitle class="sr-only">{{ title || $t('dialogs.title') }}</ModalTitle>
		<div ref="portal"/>
		<ConfigProvider :teleport-to="portal">
			<slot :modal="modal"/>
		</ConfigProvider>
	</Modal>
	<template v-else>
		<Head v-if="title" :title="title"/>
		<slot :modal="null"/>
	</template>
</template>

<script setup>
	import { useTemplateRef } from 'vue';
	import { ConfigProvider } from 'reka-ui';
	import { Head } from '@inertiajs/vue3';
	import { Modal, ModalTitle, useModal } from '@inertiaui/modal-vue';

	defineProps({
		title: String,
	});

	const modal = useModal();
	const portal = useTemplateRef('portal');
</script>
