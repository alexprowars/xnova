<template>
	<nav class="tabs">
		<Link :href="base + '/edit'">
			<ArrowLeft />
			{{ labels.back_edit }}
		</Link>
		<Link
			v-for="key in types"
			:key="key"
			:href="base + '/logs?type=' + key"
			:aria-current="page.type === key ? 'page' : null"
		>
			{{ labels[key] }}
		</Link>
	</nav>
	<DataTable :columns="page.columns" :rows="page.rows.data" />
	<Pagination :rows="page.rows" />
</template>

<script setup>
	import { computed } from 'vue';
	import { Link } from '@inertiajs/vue3';
	import { ArrowLeft } from '@lucide/vue';
	import { useAdmin } from '../navigation';
	import DataTable from '../components/DataTable.vue';
	import Pagination from '../components/Pagination.vue';

	const props = defineProps({ page: Object });
	const { labels } = useAdmin();
	const types = ['transfers', 'ips', 'credits', 'attacks', 'referrals', 'friends'];
	const base = computed(() => '/admin/users/' + props.page.id);
</script>
