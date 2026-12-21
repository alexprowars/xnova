<template>
	<dialog
		ref="dialog"
		class="quick-search"
		:aria-label="labels.search_menu"
		@click.self="dialog.close()"
	>
		<div class="search-bar">
			<Search />
			<input
				v-model="query"
				:placeholder="labels.search_menu"
				:aria-label="labels.search_menu"
				autofocus
				@keydown.down.prevent="move(1)"
				@keydown.up.prevent="move(-1)"
				@keydown.enter.prevent="visit"
			/>
			<button class="icon" :aria-label="labels.close" @click="dialog.close()"><X /></button>
		</div>
		<div class="search-list">
			<Link
				v-for="(item, index) in results"
				:key="item.url"
				:href="item.url"
				:class="{ current: selected === index }"
				@mouseenter="selected = index"
				@click="dialog.close()"
			>
				<component :is="icons[item.key]" />
				{{ item.label }}
				<CornerDownLeft v-if="selected === index" class="end" />
			</Link>
			<p v-if="!results.length" class="muted">{{ labels.no_results }}</p>
		</div>
	</dialog>
</template>

<script setup>
	import { computed, nextTick, ref, watch } from 'vue';
	import { Link, router } from '@inertiajs/vue3';
	import { CornerDownLeft, Search, X } from '@lucide/vue';
	import { icons, sectionUrl, useAdmin } from '../navigation';

	const { navigation, can, sectionLabel, labels } = useAdmin();
	const dialog = ref();
	const query = ref('');
	const selected = ref(0);

	const results = computed(() => {
		const term = query.value.trim();
		const keys = ['dashboard', ...navigation.value.flatMap((group) => group.items)];
		const items = keys
			.filter((key) => sectionLabel(key).toLowerCase().includes(term.toLowerCase()))
			.map((key) => ({ key, label: sectionLabel(key), url: sectionUrl(key) }));

		if (term && can('users')) {
			items.push({
				key: 'users',
				label: labels.value.search_users + ' «' + term + '»',
				url: '/admin/users?q=' + encodeURIComponent(term),
			});
		}

		return items;
	});

	watch(query, () => {
		selected.value = 0;
	});

	async function move(direction) {
		const count = results.value.length;

		if (!count) {
			return;
		}

		selected.value = (selected.value + direction + count) % count;
		await nextTick();
		dialog.value.querySelector('.current')?.scrollIntoView({ block: 'nearest' });
	}

	function visit() {
		const item = results.value[selected.value];

		if (!item) {
			return;
		}

		dialog.value.close();
		router.visit(item.url);
	}

	function open() {
		query.value = '';
		selected.value = 0;
		dialog.value.showModal();
		dialog.value.querySelector('input').focus();
	}

	defineExpose({ open });
</script>
