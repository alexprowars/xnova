<template>
	<div ref="wrapper" class="table-wrap panel">
		<table>
			<thead>
				<tr>
					<th v-if="selected" scope="col" class="selection">
						<input
							type="checkbox"
							:aria-label="labels.select_page"
							:disabled="!rows.length"
							:checked="allSelected"
							:indeterminate="selected.length > 0 && !allSelected"
							@change="selected = $event.target.checked ? rows.map((row) => row.id) : []"
						/>
					</th>
					<th
						v-for="key in visibleColumns"
						:key="key"
						scope="col"
						:aria-sort="sortOrder(key)"
						:class="'col-' + key"
					>
						<button
							v-if="order?.sortable.includes(key)"
							type="button"
							@click="$emit('sort', key)"
						>
							{{ labels[key] }}
							<ArrowUp v-if="order.sort === key && order.direction === 'asc'" />
							<ArrowDown v-else-if="order.sort === key" />
						</button>
						<template v-else>{{ labels[key] }}</template>
					</th>
					<th v-if="$slots.actions" class="row-actions" scope="col">{{ labels.actions }}</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="row in rows" :key="row.id" :class="{ selected: selected?.includes(row.id) }">
					<td v-if="selected" class="selection">
						<input
							v-model="selected"
							type="checkbox"
							:aria-label="labels.select_record + ' ' + row.id"
							:value="row.id"
						/>
					</td>
					<td v-for="key in visibleColumns" :key="key" :class="'col-' + key">
						<slot :name="key" :row="row" :value="row[key]">
							<TableCell
								:column="key"
								:row="row"
								:value="row[key]"
								:resource="resource"
								:detail="key === 'username' ? playerDetail : null"
							/>
						</slot>
					</td>
					<td v-if="$slots.actions" class="row-actions">
						<div class="tools"><slot name="actions" :row="row" /></div>
					</td>
				</tr>
			</tbody>
		</table>
		<div v-if="!rows.length" class="empty">
			<Inbox />
			{{ order && Object.keys(order.values).length ? labels.no_results : labels.empty }}
		</div>
	</div>
</template>

<script setup>
	import { computed, useTemplateRef } from 'vue';
	import { useElementSize } from '@vueuse/core';
	import { ArrowDown, ArrowUp, Inbox } from '@lucide/vue';
	import { useAdmin } from '../navigation';
	import TableCell from './TableCell.vue';

	const props = defineProps({
		rows: Array,
		columns: Array,
		order: Object,
		resource: String,
	});

	defineEmits(['sort']);

	const { labels } = useAdmin();
	const { width } = useElementSize(useTemplateRef('wrapper'));
	const playerDetail = computed(() => {
		if (!props.columns.includes('username')) {
			return null;
		}

		if (width.value < 1090 && props.columns.includes('email')) {
			return 'email';
		}

		if (width.value < 760 && props.columns.includes('status')) {
			return 'status';
		}

		return null;
	});

	const visibleColumns = computed(() => props.columns.filter((key) => key !== playerDetail.value));

	const selected = defineModel('selected', { type: Array });
	const allSelected = computed(
		() => props.rows.length > 0 && selected.value?.length === props.rows.length,
	);

	function sortOrder(key) {
		if (props.order?.sort !== key) {
			return;
		}

		return props.order.direction === 'asc' ? 'ascending' : 'descending';
	}
</script>
