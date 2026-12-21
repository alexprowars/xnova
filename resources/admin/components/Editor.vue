<template>
	<div>
		<form class="editor panel" @submit.prevent="save" novalidate>
			<header v-if="title || description">
				<h2 v-if="title">{{ title }}</h2>
				<p v-if="description">{{ description }}</p>
			</header>

			<div v-if="form.hasErrors" ref="summary" class="validation" role="alert" tabindex="-1">
				<strong>{{ labels.fields_error }}</strong>
				<p v-for="(error, key) in form.errors" :key="key">
					{{ labels[key.split('.')[0]] ?? key }} · {{ error }}
				</p>
			</div>

			<slot :form="form" />

			<footer v-if="form.isDirty || creating || form.hasErrors" class="save-bar tools">
				<span v-if="form.isDirty" class="inline">
					<Info />
					{{ labels.unsaved }}
				</span>
				<small v-if="form.progress">{{ form.progress.percentage }}%</small>
				<button
					v-if="form.isDirty"
					type="button"
					class="button end"
					:disabled="form.processing"
					@click="reset"
				>
					{{ labels.cancel }}
				</button>
				<Link v-else-if="creating" :href="base" class="button end">{{ labels.cancel }}</Link>
				<button class="button" :class="submitClass" :disabled="form.processing">
					{{ form.processing ? labels.processing : submitLabel }}
				</button>
			</footer>
		</form>

		<dialog v-if="confirmText" ref="confirmation" class="modal" :aria-label="title">
			<h2>{{ confirmText }}</h2>
			<footer class="tools">
				<button class="button end" @click="confirmation.close()">{{ labels.cancel }}</button>
				<button class="button" :class="submitClass" :disabled="form.processing" @click="submit">
					{{ submitLabel }}
				</button>
			</footer>
		</dialog>
	</div>
</template>

<script setup>
	import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
	import { useEventListener } from '@vueuse/core';
	import { Link, router, useForm } from '@inertiajs/vue3';
	import { Info } from '@lucide/vue';
	import { sectionUrl, useAdmin } from '../navigation';

	const props = defineProps({
		page: Object,
		title: String,
		description: String,
		confirmText: String,
		submitText: String,
	});

	const emit = defineEmits(['reset']);

	const { labels } = useAdmin();
	const confirmation = ref();
	const summary = ref();
	const form = useForm({ ...props.page.values });
	const base = computed(() => sectionUrl(props.page.resource));
	const creating = computed(
		() => !props.page.id && !['settings', 'mailing'].includes(props.page.resource),
	);

	const submitLabel = computed(
		() => props.submitText || (creating.value ? labels.value.create : labels.value.save),
	);
	const submitClass = computed(() => (creating.value || props.submitText ? 'primary' : 'success'));

	watch(
		() => props.page.values,
		(values) => {
			if (!form.isDirty) {
				form.defaults(values).reset();
			}
		},
	);

	const stop = router.on('before', (event) => {
		const visit = event.detail.visit;

		if (form.isDirty && visit.method === 'get' && !visit.preserveState) {
			return window.confirm(labels.value.discard);
		}
	});

	onUnmounted(stop);

	useEventListener(window, 'beforeunload', (event) => {
		if (form.isDirty && !form.processing) {
			event.preventDefault();
		}
	});

	function reset() {
		form.defaults(props.page.values).resetAndClearErrors();
		emit('reset');
	}

	function save() {
		if (props.confirmText) {
			confirmation.value.showModal();
		} else {
			submit();
		}
	}

	function submit() {
		confirmation.value?.close();

		const url = props.page.id ? base.value + '/' + props.page.id : base.value;

		form.post(url, {
			preserveScroll: !creating.value,
			preserveState: creating.value ? 'errors' : true,
			onSuccess: reset,
			async onError() {
				await nextTick();
				summary.value?.focus();
			},
		});
	}
</script>
