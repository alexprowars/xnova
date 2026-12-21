<template>
	<span
		class="portrait"
		:style="{ '--tone': id ? tones[id % tones.length] : 'var(--label)' }"
		aria-hidden="true"
	>
		<img v-if="src && src !== failed" :src="src" alt="" loading="lazy" @error="failed = src" />
		<template v-else>{{ name?.slice(0, 1).toUpperCase() }}</template>
	</span>
</template>

<script setup>
	import { ref } from 'vue';

	defineProps({
		id: Number,
		name: String,
		src: String,
	});

	const failed = ref();
	const tones = ['var(--violet)', 'var(--orange)', 'var(--blue)', 'var(--positive)', 'var(--teal)'];
</script>
