<template>
	<dialog
		class="modal"
		ref="dialog"
		:aria-label="action.title"
		@cancel="form.processing && $event.preventDefault()"
		@close="$emit('close')"
	>
		<form @submit.prevent="submit">
			<h2>{{ action.title }}</h2>
			<p>{{ action.description || labels.confirm_action }}</p>
			<Field v-for="field in action.fields" :key="field.name" :form="form" v-bind="field" />
			<p v-for="error in generalErrors" :key="error" role="alert">{{ error }}</p>
			<footer class="tools">
				<button
					type="button"
					class="button end"
					:disabled="form.processing"
					@click="dialog.close()"
				>
					{{ labels.cancel }}
				</button>
				<button
					class="button"
					:class="action.danger ? 'destructive' : 'primary'"
					:disabled="form.processing"
				>
					{{ form.processing ? labels.processing : labels.confirm }}
				</button>
			</footer>
		</form>
	</dialog>
</template>

<script setup>
	import { computed, onMounted, ref } from 'vue';
	import { useForm } from '@inertiajs/vue3';
	import Field from './Field.vue';
	import { useAdmin } from '../navigation';

	const props = defineProps({ action: Object });
	defineEmits(['close']);

	const { labels } = useAdmin();
	const dialog = ref();
	const form = useForm(props.action.data);
	const generalErrors = computed(() => {
		const fields = props.action.fields?.map((field) => field.name) ?? [];

		return Object.entries(form.errors)
			.filter(([name]) => !fields.includes(name))
			.map(([, message]) => message);
	});

	onMounted(() => dialog.value.showModal());

	function submit() {
		form.submit(props.action.method ?? 'post', props.action.url, {
			preserveScroll: true,
			onSuccess: () => dialog.value?.close(),
		});
	}
</script>
