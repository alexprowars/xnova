<template>
	<div ref="recaptchaRef"></div>
</template>

<script setup lang="ts">
	import { onMounted, useTemplateRef } from 'vue';
	import { useI18n } from 'vue-i18n';
	import { useScriptTag } from '@vueuse/core';

	const { action } = defineProps({
		action: {
			type: String,
			default: 'submit',
		}
	});

	const recaptchaRef = useTemplateRef('recaptchaRef');
	const model = defineModel({ default: '' });
	const siteKey = import.meta.env.VITE_RECAPTCHA_KEY;

	let widgetId: number | undefined;

	const { load } = useScriptTag(
		'https://www.google.com/recaptcha/enterprise.js?render=explicit&hl=' + (useI18n()?.locale.value || ''),
		undefined,
		{ manual: true }
	);

	onMounted(async () => {
		await load();
		window.grecaptcha.enterprise.ready(renderRecaptcha);
	});

	function renderRecaptcha() {
		if (!recaptchaRef.value) {
			return;
		}

		widgetId = window.grecaptcha.enterprise.render(recaptchaRef.value, {
			sitekey: siteKey,
			action: action,
			callback: (token: string) => {
				model.value = token;
			},
		});
	}

	function reset() {
		if (widgetId !== undefined) {
			window.grecaptcha.enterprise.reset(widgetId);
			model.value = '';
		}
	}

	defineExpose({ reset });
</script>
