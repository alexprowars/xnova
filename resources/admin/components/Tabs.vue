<template>
	<nav class="tabs">
		<button
			v-for="item in items"
			:key="item.key"
			type="button"
			:aria-pressed="item.key === selected"
			@click="selected = item.key"
		>
			<component v-if="item.icon" :is="item.icon" />
			{{ labels[item.key] }}
			<span v-if="item.count != null" class="count">{{ item.count }}</span>
		</button>
		<slot />
	</nav>
</template>

<script setup>
	import { useAdmin } from '../navigation';

	defineProps({ items: Array });
	const selected = defineModel();
	const { labels } = useAdmin();
</script>
