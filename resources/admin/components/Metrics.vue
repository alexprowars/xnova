<template>
	<div class="metrics">
		<Link
			v-for="(value, key) in values"
			:key="key"
			class="metric panel"
			:class="'metric-' + key"
			:href="key === 'online' ? sectionUrl('users') + '?scope=online' : sectionUrl(key)"
		>
			<span class="metric-icon"><component :is="icons[key]" /></span>
			<span>{{ labels[key] }}</span>
			<ArrowUpRight class="end" />
			<strong>{{ value.toLocaleString(page.props.locale) }}</strong>
		</Link>
	</div>
</template>

<script setup>
	import { Link, usePage } from '@inertiajs/vue3';
	import { ArrowUpRight } from '@lucide/vue';
	import { useAdmin, icons, sectionUrl } from '../navigation';

	defineProps({ values: Object });
	const { labels } = useAdmin();
	const page = usePage();
</script>
