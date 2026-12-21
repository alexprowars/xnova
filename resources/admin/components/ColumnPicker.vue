<template>
	<button type="button" class="button" :title="labels.columns" @click="dialog.showModal()">
		<Columns3 />
		<span class="tool-label">{{ labels.columns }}</span>
	</button>
	<dialog class="modal" ref="dialog" :aria-label="labels.columns">
		<header class="tools">
			<h2>{{ labels.columns }}</h2>
			<button type="button" class="icon end" :title="labels.close" @click="dialog.close()">
				<X />
			</button>
		</header>
		<div class="choices">
			<label v-for="key in columns" :key="key">
				<input
					type="checkbox"
					v-model="visible"
					:value="key"
					:disabled="visible.length === 1 && visible.includes(key)"
				/>
				{{ labels[key] }}
			</label>
		</div>
		<footer class="tools">
			<button type="button" class="button" @click="visible = []">
				{{ labels.reset }}
			</button>
			<button type="button" class="button primary end" @click="dialog.close()">
				{{ labels.close }}
			</button>
		</footer>
	</dialog>
</template>

<script setup>
	import { ref } from 'vue';
	import { Columns3, X } from '@lucide/vue';
	import { useAdmin } from '../navigation';

	defineProps({ columns: Array });

	const { labels } = useAdmin();
	const visible = defineModel();
	const dialog = ref();
</script>
