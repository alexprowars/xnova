<template>
	<div class="field" :class="{ wide: wide || type === 'textarea' }">
		<label v-if="type === 'checkbox'" class="switch">
			<input type="checkbox" v-model="form[name]" role="switch" />
			{{ labels[name] }}
		</label>
		<template v-else>
			<label :for="id">{{ labels[name] }}</label>
			<textarea
				v-if="type === 'textarea'"
				:id="id"
				v-model="form[name]"
				:name="name"
				:rows="rows"
				:aria-invalid="!!error"
			/>
			<select
				v-else-if="options"
				:id="id"
				v-model="form[name]"
				:name="name"
				:aria-invalid="!!error"
				:disabled="disabled"
			>
				<option v-for="(label, value) in options" :key="value" :value="value">
					{{ label || '—' }}
				</option>
			</select>
			<input
				v-else
				:id="id"
				v-model="form[name]"
				:name="name"
				:type="type"
				:step="type === 'number' ? 'any' : 1"
				:autocomplete="type === 'password' ? 'new-password' : 'off'"
				:aria-invalid="!!error"
			/>
		</template>
		<small v-if="help">{{ help }}</small>
		<small v-if="error" role="alert">{{ error }}</small>
	</div>
</template>

<script setup>
	import { computed, useId } from 'vue';
	import { useAdmin } from '../navigation';

	const props = defineProps({
		form: Object,
		name: String,
		type: { type: String, default: 'text' },
		options: [Object, Array],
		rows: { type: Number, default: 5 },
		help: String,
		wide: Boolean,
		disabled: Boolean,
	});

	const { labels } = useAdmin();
	const id = useId();
	const error = computed(() => props.form.errors[props.name]);
</script>
