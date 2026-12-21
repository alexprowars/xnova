<template>
	<Tabs
		v-if="page.scopes.length"
		:items="tabs"
		:model-value="page.values.scope || 'all'"
		@update:model-value="visit({ scope: $event === 'all' ? '' : $event })"
	/>

	<form class="filter-form" @submit.prevent="visit(filters)">
		<div class="toolbar">
			<div class="query">
				<button type="submit" class="icon" :title="labels.filter">
					<Search />
				</button>
				<input
					v-model="filters[searchKey]"
					type="search"
					:aria-label="labels.search"
					:placeholder="placeholder"
				/>
				<button v-if="filters[searchKey]" class="icon" type="submit" :title="labels.filter">
					<CornerDownLeft />
				</button>
			</div>
			<div class="sort-picker">
				<button
					type="button"
					class="icon"
					:title="page.direction === 'asc' ? labels.descending : labels.ascending"
					@click="sort(page.sort)"
				>
					<ArrowUpWideNarrow v-if="page.direction === 'asc'" />
					<ArrowDownWideNarrow v-else />
				</button>
				<label>
					<span>{{ labels[page.sort] }}</span>
					<ChevronDown />
					<select
						:value="page.sort"
						:aria-label="labels.sort"
						@change="sort($event.target.value)"
					>
						<option v-for="key in page.sortable" :key="key" :value="key">
							{{ labels[key] }}
						</option>
					</select>
				</label>
			</div>
			<button
				v-if="extraFilters.length"
				class="button"
				type="button"
				:title="labels.filters"
				:aria-expanded="expanded"
				@click="expanded = !expanded"
			>
				<ListFilter />
				<span class="tool-label">{{ labels.filters }}</span>
				<span class="count" v-if="activeFilters">{{ activeFilters }}</span>
			</button>
			<Link
				v-if="Object.keys(page.values).length || expanded"
				:href="base"
				class="icon"
				:title="labels.reset"
			>
				<RotateCcw />
			</Link>
			<div class="tools end">
				<ColumnPicker v-model="visible" :columns="page.columns" />
				<Link
					v-if="canCreate"
					class="button primary"
					:href="base + '/create'"
					:title="labels.create"
				>
					<Plus />
					<span class="tool-label">{{ labels.create }}</span>
				</Link>
				<Link
					v-else-if="page.resource === 'messages' && can('mailing')"
					class="button primary"
					:href="sectionUrl('mailing')"
					:title="labels.mailing"
				>
					<Send />
					<span class="tool-label">{{ labels.mailing_short }}</span>
				</Link>
			</div>
		</div>

		<div v-if="expanded" class="advanced panel">
			<label v-for="key in extraFilters" :key="key" class="field">
				{{ labels[key] }}
				<select v-if="page.options[key]" v-model="filters[key]">
					<option value="">{{ labels.all }}</option>
					<option v-for="(label, id) in page.options[key]" :key="id" :value="id">
						{{ label }}
					</option>
				</select>
				<input v-else v-model="filters[key]" type="text" />
			</label>
			<button class="button primary">{{ labels.apply }}</button>
		</div>
	</form>

	<DataTable
		v-model:selected="selected"
		:resource="page.resource"
		:rows="page.rows.data"
		:columns="visible"
		:order="page"
		@sort="sort"
	>
		<template #actions="{ row }">
			<RecordActions :resource="page.resource" :row="row" />
		</template>
	</DataTable>

	<Pagination :rows="page.rows">
		<label class="inline">
			{{ labels.per_page }}
			<select :value="page.rows.per_page" @change="visit({ per_page: $event.target.value })">
				<option v-for="size in [10, 20, 50, 100]" :key="size">{{ size }}</option>
			</select>
		</label>
	</Pagination>

	<SelectionBar v-if="selected.length" :ids="selected" @clear="selected = []" />
</template>

<script setup>
	import { computed, ref, watch } from 'vue';
	import { Link, router } from '@inertiajs/vue3';
	import {
		ArrowDownWideNarrow,
		ArrowUpWideNarrow,
		ChevronDown,
		CornerDownLeft,
		ListFilter,
		Plus,
		RotateCcw,
		Search,
		Send,
	} from '@lucide/vue';
	import { useColumns } from '../columns';
	import { sectionUrl, useAdmin } from '../navigation';
	import ColumnPicker from '../components/ColumnPicker.vue';
	import DataTable from '../components/DataTable.vue';
	import Pagination from '../components/Pagination.vue';
	import RecordActions from '../components/RecordActions.vue';
	import SelectionBar from '../components/SelectionBar.vue';
	import Tabs from '../components/Tabs.vue';

	const props = defineProps({ page: Object });
	const { labels, can } = useAdmin();
	const base = computed(() => sectionUrl(props.page.resource));
	const canCreate = computed(() => !['fleets', 'messages'].includes(props.page.resource));
	const visible = useColumns(props.page.resource, props.page.columns);
	const selected = ref([]);

	const searchKey = computed(() => (props.page.searchable.length ? 'q' : 'id'));
	const placeholder = computed(() => {
		const keys = ['id', ...props.page.searchable];

		return keys.map((key) => labels.value[key]).join(', ');
	});
	const extraFilters = computed(() => props.page.filters.filter((key) => key !== searchKey.value));
	const activeFilters = computed(
		() => extraFilters.value.filter((key) => props.page.values[key]).length,
	);
	const expanded = ref(activeFilters.value > 0);
	const filters = ref({});

	const tabs = computed(() =>
		['all', ...props.page.scopes].map((key) => ({
			key,
			count: props.page.metrics[key],
		})),
	);

	watch(
		() => props.page,
		(page) => {
			const empty = Object.fromEntries(page.filters.map((key) => [key, '']));

			filters.value = { ...empty, ...page.values };
			selected.value = [];
		},
		{ immediate: true },
	);

	function visit(changes) {
		const query = {
			...props.page.values,
			per_page: props.page.rows.per_page,
			sort: props.page.sort,
			direction: props.page.direction,
			...changes,
		};

		for (const key of Object.keys(query)) {
			if (query[key] === '' || query[key] == null) {
				delete query[key];
			}
		}

		router.get(base.value, query, { preserveState: true });
	}

	function sort(key) {
		const descending = props.page.sort === key && props.page.direction === 'asc';

		visit({ sort: key, direction: descending ? 'desc' : 'asc' });
	}
</script>
