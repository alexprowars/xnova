<template>
	<span class="status" :class="status">
		{{ labels[status === 'blocked' ? 'banned' : status] }}
	</span>
</template>

<script setup>
	import { useAdmin } from '../navigation';

	defineProps({ status: String });

	const { labels } = useAdmin();
</script>
