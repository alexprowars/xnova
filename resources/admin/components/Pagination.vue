<template>
	<footer class="pagination">
		<span>{{ rows.from || 0 }}–{{ rows.to || 0 }} / {{ rows.total }}</span>
		<slot />
		<div class="tools end">
			<button
				class="icon"
				:title="labels.first_page"
				:disabled="!rows.prev_page_url"
				@click="visit(rows.first_page_url)"
			>
				<ChevronsLeft />
			</button>
			<button
				class="icon"
				:title="labels.previous"
				:disabled="!rows.prev_page_url"
				@click="visit(rows.prev_page_url)"
			>
				<ChevronLeft />
			</button>
			<span>{{ rows.current_page }} / {{ rows.last_page }}</span>
			<button
				class="icon"
				:title="labels.next"
				:disabled="!rows.next_page_url"
				@click="visit(rows.next_page_url)"
			>
				<ChevronRight />
			</button>
			<button
				class="icon"
				:title="labels.last_page"
				:disabled="!rows.next_page_url"
				@click="visit(rows.last_page_url)"
			>
				<ChevronsRight />
			</button>
		</div>
	</footer>
</template>

<script setup>
	import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight } from '@lucide/vue';
	import { router } from '@inertiajs/vue3';
	import { useAdmin } from '../navigation';

	defineProps({ rows: Object });
	const { labels } = useAdmin();

	function visit(url) {
		router.get(url, {}, { preserveState: true });
	}
</script>
