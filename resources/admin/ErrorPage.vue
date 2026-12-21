<template>
	<Head :title="String(page.status)" />
	<main class="error-screen">
		<img :src="brandLogo" width="156" height="48" alt="XNova" />
		<h1>{{ page.status }}</h1>
		<p>{{ page.message }}</p>
		<a class="button" href="/">{{ locale === 'ru' ? 'На главную' : 'Home' }}</a>
	</main>
</template>

<script setup>
	import { Head } from '@inertiajs/vue3';
	import brandLogo from '~/images/brand.png';

	defineProps({ page: Object, locale: String });
</script>
