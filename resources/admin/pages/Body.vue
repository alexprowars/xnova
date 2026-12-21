<template>
	<Tabs v-if="page.id" v-model="current" :items="tabs" />

	<Editor
		v-show="current === 'general' || current === 'stock'"
		v-slot="{ form }"
		:page="page"
		:title="page.id ? labels[current] : labels.new_record"
		:description="!page.id && page.resource === 'moons' ? labels.moon_size_help : ''"
	>
		<template v-if="current === 'general'">
			<div v-if="page.id" class="tools wrap">
				<template v-for="item in links" :key="item.url ?? item.text">
					<Link v-if="item.url" :href="item.url" class="button">
						{{ item.text }}
						<ArrowUpRight />
					</Link>
					<span v-else>{{ item.text }}</span>
				</template>
				<Link v-if="page.createMoon" :href="page.createMoon" class="button">
					<Plus />
					{{ labels.create_moon }}
				</Link>
				<RecordActions :resource="page.resource" :row="page" editing />
			</div>
			<div class="fields">
				<Field :form="form" name="name" />
				<Field :form="form" name="user_id" type="number" />
			</div>
			<section>
				<h2>{{ labels.location }}</h2>
				<div class="fields three">
					<Field
						v-for="key in ['galaxy', 'system', 'planet']"
						:key="key"
						:form="form"
						:name="key"
						type="number"
					/>
				</div>
			</section>
			<section v-if="page.id || page.resource === 'moons'">
				<h2>{{ labels.details }}</h2>
				<div class="fields">
					<Field :form="form" name="diameter" type="number" />
					<template v-if="page.id">
						<Field :form="form" name="field_max" type="number" />
						<Field :form="form" name="temp_min" type="number" />
						<Field :form="form" name="temp_max" type="number" />
					</template>
				</div>
			</section>
		</template>
		<div v-else class="fields">
			<Field v-for="key in resources" :key="key" :form="form" :name="key" type="number" />
		</div>
	</Editor>

	<LevelTable v-if="current === 'buildings'" :rows="page.buildings" :url="base + '/buildings'" />
	<DataTable
		v-if="current === 'queue'"
		:columns="['id', 'name', 'level', 'operation', 'date', 'date_end']"
		:rows="page.queue"
	>
		<template #actions="{ row }">
			<button class="icon" :title="labels.complete" @click="process(row, 'complete')">
				<Check />
			</button>
			<button class="icon danger" :title="labels.delete" @click="process(row, 'delete')">
				<Trash2 />
			</button>
		</template>
	</DataTable>
</template>

<script setup>
	import { computed, ref } from 'vue';
	import { Link } from '@inertiajs/vue3';
	import {
		ArrowUpRight,
		Boxes,
		Building2,
		Check,
		ListOrdered,
		Plus,
		SlidersHorizontal,
		Trash2,
	} from '@lucide/vue';
	import { sectionUrl, useAdmin } from '../navigation';
	import { useAction } from '../actions';
	import DataTable from '../components/DataTable.vue';
	import Editor from '../components/Editor.vue';
	import Field from '../components/Field.vue';
	import LevelTable from '../components/LevelTable.vue';
	import RecordActions from '../components/RecordActions.vue';
	import Tabs from '../components/Tabs.vue';

	const props = defineProps({ page: Object });
	const { labels } = useAdmin();
	const action = useAction();
	const current = ref('general');
	const base = computed(() => sectionUrl(props.page.resource) + '/' + props.page.id);
	const links = computed(() => [props.page.owner, props.page.related].filter(Boolean));
	const resources = ['metal', 'crystal', 'deuterium', 'debris_metal', 'debris_crystal'];
	const tabs = computed(() => [
		{ key: 'general', icon: SlidersHorizontal },
		{ key: 'stock', icon: Boxes },
		{ key: 'buildings', icon: Building2 },
		{ key: 'queue', icon: ListOrdered, count: props.page.queue?.length },
	]);

	function process(row, operation) {
		action({
			title: labels.value[operation] + ' · ' + row.name,
			url: base.value + '/queue/' + row.id,
			data: { action: operation },
			danger: operation === 'delete',
		});
	}
</script>
