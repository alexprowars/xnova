<template>
	<p v-if="error" role="alert">{{ data?.message || $t('dialogs.load_error') }}</p>
	<ContentBody v-else-if="data" v-bind="data"/>
	<p v-else role="status">{{ $t('dialogs.loading') }}</p>
</template>

<script setup>
	import { usePage } from '@inertiajs/vue3';
	import { useFetch } from '@vueuse/core';
	import { onBeforeUnmount, onMounted } from 'vue';
	import ContentBody from './Body.vue';

	defineOptions({ inheritAttrs: false });

	const props = defineProps({
		href: {
			type: String,
			required: true
		}
	});

	const page = usePage();

	const { data, error, execute, abort } = useFetch(props.href, {
		headers: {
			Accept: 'application/json',
			Locale: page.props.locale
		},
	}, {
		immediate: false,
		updateDataOnError: true,
	}).json();

	onMounted(() => execute());
	onBeforeUnmount(() => abort());
</script>
