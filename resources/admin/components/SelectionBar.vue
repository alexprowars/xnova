<template>
	<div class="selection-bar tools">
		<span class="count">{{ ids.length }}</span>
		<button type="button" class="text-button" aria-live="polite" @click="copyIds">
			<Check v-if="copied" />
			<Copy v-else />
			{{ copied ? labels.copied : labels.copy_ids }}
		</button>
		<small v-if="failed" role="alert">{{ labels.copy_error }}</small>
		<button type="button" class="icon" :title="labels.close" @click="$emit('clear')">
			<X />
		</button>
	</div>
</template>

<script setup>
	import { ref } from 'vue';
	import { useClipboard } from '@vueuse/core';
	import { Check, Copy, X } from '@lucide/vue';
	import { useAdmin } from '../navigation';

	const props = defineProps({ ids: Array });
	defineEmits(['clear']);

	const { labels } = useAdmin();
	const { copy, copied } = useClipboard({ legacy: true });
	const failed = ref(false);

	async function copyIds() {
		failed.value = false;

		try {
			await copy(props.ids.join(', '));
		} catch {
			failed.value = true;
		}
	}
</script>
