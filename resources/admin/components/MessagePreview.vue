<template>
	<button class="text-button" @click="open">
		<Eye />
		{{ labels.view }}
	</button>
	<dialog ref="dialog" class="modal message" :aria-label="labels.message">
		<header class="tools">
			<h2>{{ message?.subject || labels.message }}</h2>
			<button class="icon end" :title="labels.close" @click="dialog.close()"><X /></button>
		</header>
		<p v-if="failed" role="alert">{{ labels.message_load_failed }}</p>
		<p v-else-if="!message" role="status">{{ labels.processing }}</p>
		<TextViewer v-else :text="message.text" />
	</dialog>
</template>

<script setup>
	import { defineAsyncComponent, ref } from 'vue';
	import { Eye, X } from '@lucide/vue';
	import { usePage } from '@inertiajs/vue3';
	import { useAdmin } from '../navigation';

	const TextViewer = defineAsyncComponent(() => import('~/components/TextViewer.vue'));
	const props = defineProps({ url: String });
	const { labels } = useAdmin();
	const page = usePage();
	const dialog = ref();
	const message = ref();
	const failed = ref(false);

	async function open() {
		dialog.value.showModal();
		message.value = null;
		failed.value = false;

		try {
			const { setLocale } = await import('~/i18n.js');
			setLocale(page.props.locale);
			const response = await fetch(props.url, { headers: { Accept: 'application/json' } });

			if (!response.ok) {
				failed.value = true;
				return;
			}

			message.value = await response.json();
		} catch {
			failed.value = true;
		}
	}
</script>
