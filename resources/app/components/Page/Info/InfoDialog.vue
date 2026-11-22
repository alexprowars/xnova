<template>
	<p v-if="error" role="alert">{{ data?.message || $t('dialogs.load_error') }}</p>
	<InfoContent v-else-if="data" :item="data.item"/>
	<p v-else role="status">{{ $t('dialogs.loading') }}</p>
</template>

<script setup>
	import { usePage } from '@inertiajs/vue3';
	import { useFetch } from '@vueuse/core';
	import { onBeforeUnmount, onMounted } from 'vue';
	import InfoContent from './Content.vue';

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
