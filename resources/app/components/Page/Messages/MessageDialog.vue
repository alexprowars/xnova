<template>
	<p v-if="error" role="alert">{{ data?.message || $t('dialogs.load_error') }}</p>
	<p v-else-if="!data" role="status">{{ $t('dialogs.loading') }}</p>
	<MessageForm v-else v-bind="data" @sent="$emit('close')"/>
</template>

<script setup>
	import { usePage } from '@inertiajs/vue3';
	import { useFetch } from '@vueuse/core';
	import { onBeforeUnmount, onMounted } from 'vue';
	import MessageForm from './Form.vue';

	defineOptions({ inheritAttrs: false });

	const props = defineProps({
		href: {
			type: String,
			required: true
		},
	});

	defineEmits(['close']);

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
