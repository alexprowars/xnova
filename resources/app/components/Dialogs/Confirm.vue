<template>
	<Modal v-slot="{ close }" role="alertdialog" close-explicitly max-width="sm">
		<div class="dialog-message">
			<ModalTitle v-if="title" class="dialog-title" v-html="title"/>
			<div v-if="title" class="dialog-text" v-html="content"></div>
			<ModalTitle v-else class="dialog-text dialog-text--heading" v-html="content"/>
		</div>
		<div class="dialog-buttons">
			<button
				v-for="(button, index) in buttons"
				:key="index"
				type="button"
				class="button"
				:class="[button.class, { 'is-secondary': !button.handler }]"
				@click.stop="close(); button.handler?.()"
				v-html="button.title"
			></button>
		</div>
	</Modal>
</template>

<script setup>
	import { Modal, ModalTitle } from '@inertiaui/modal-vue';

	defineProps({
		title: String,
		content: String,
		buttons: Array,
	});
</script>
