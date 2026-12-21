<template>
	<fieldset class="field wide">
		<legend>{{ labels[name] }}</legend>
		<div class="choices">
			<label v-for="(text, id) in options" :key="id">
				<input type="checkbox" v-model="form[name]" :value="Number(id)" />
				{{ text }}
			</label>
		</div>
		<small v-if="!Object.keys(options).length">{{ labels.empty }}</small>
	</fieldset>
</template>

<script setup>
	import { useAdmin } from '../navigation';

	defineProps({
		form: Object,
		name: String,
		options: [Object, Array],
	});

	const { labels } = useAdmin();
</script>
