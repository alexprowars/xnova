<template>
	<DataTable :columns="['id', 'name', 'level']" :rows="rows">
		<template #actions="{ row }">
			<button class="icon" :title="labels.change_level" @click="edit(row)">
				<Pencil />
			</button>
		</template>
	</DataTable>
</template>

<script setup>
	import { Pencil } from '@lucide/vue';
	import { useAdmin } from '../navigation';
	import { useAction } from '../actions';
	import DataTable from './DataTable.vue';

	const props = defineProps({ rows: Array, url: String });
	const { labels } = useAdmin();
	const action = useAction();

	function edit(row) {
		action({
			title: labels.value.change_level + ' · ' + row.name,
			url: props.url + '/' + row.id,
			data: { level: row.level },
			fields: [{ name: 'level', type: 'number' }],
		});
	}
</script>
