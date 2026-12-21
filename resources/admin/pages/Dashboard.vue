<template>
	<Teleport to="#page-tools" defer>
		<div class="tools">
			<small class="timestamp">{{ labels.updated }} {{ page.updated }}</small>
			<button class="button icon" :title="labels.refresh" :disabled="loading" @click="refresh">
				<RefreshCw :class="{ spin: loading }" />
			</button>
		</div>
	</Teleport>

	<template v-if="table">
		<Metrics :values="page.metrics" />
		<div v-if="page.players" class="analytics">
			<RegistrationChart :registrations="page.players.registrations" />
			<RaceDistribution :races="page.players.races" :total="page.metrics.users" />
		</div>

		<div class="recent-heading tools wrap">
			<h2>{{ labels['recent_' + current] }}</h2>
			<Tabs v-if="tabs.length > 1" v-model="current" :items="tabs" class="segments" />
			<Link class="text-button end" :href="sectionUrl(table.resource)">
				{{ labels.show_all }}
				<ArrowUpRight />
			</Link>
		</div>
		<DataTable
			:key="current"
			:resource="table.resource"
			:columns="table.columns"
			:rows="table.rows"
		/>
	</template>

	<div v-else class="editor panel">
		<h2>{{ labels.workspace }}</h2>
		<p v-if="!navigation.length">{{ labels.no_sections }}</p>
		<section v-for="{ group, items } in navigation" :key="group">
			<h2>{{ labels[group] }}</h2>
			<div class="tools wrap">
				<Link v-for="key in items" :key="key" :href="sectionUrl(key)" class="button">
					<component :is="icons[key]" />
					{{ sectionLabel(key) }}
				</Link>
			</div>
		</section>
	</div>
</template>

<script setup>
	import { computed, defineAsyncComponent, ref } from 'vue';
	import { Link, router } from '@inertiajs/vue3';
	import { ArrowUpRight, RefreshCw } from '@lucide/vue';
	import { icons, sectionUrl, useAdmin } from '../navigation';
	import DataTable from '../components/DataTable.vue';
	import Metrics from '../components/Metrics.vue';
	import RaceDistribution from '../components/RaceDistribution.vue';
	import Tabs from '../components/Tabs.vue';

	const RegistrationChart = defineAsyncComponent(() => import('../components/RegistrationChart.vue'));
	const props = defineProps({ page: Object });
	const { labels, navigation, sectionLabel } = useAdmin();
	const tabs = computed(() => Object.keys(props.page.tables).map((key) => ({ key })));
	const current = ref(tabs.value[0]?.key);
	const table = computed(() => props.page.tables[current.value]);
	const loading = ref(false);

	function refresh() {
		loading.value = true;

		router.reload({
			onFinish() {
				loading.value = false;
			},
		});
	}
</script>
