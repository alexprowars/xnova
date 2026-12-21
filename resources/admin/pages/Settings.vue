<template>
	<Tabs v-model="current" :items="tabs" />
	<Editor
		:page="page"
		:title="labels[current]"
		:description="labels[current + '_help']"
		v-slot="{ form }"
	>
		<div v-if="current === 'registration'" class="fields three">
			<Field v-for="name in positions" :key="name" :name="name" :form="form" type="number" />
		</div>
		<div v-else-if="current === 'statistics'" class="fields">
			<Field v-for="name in counters" :key="name" :name="name" :form="form" type="number" />
		</div>
		<Field v-else name="globalMessage" :form="form" type="textarea" :rows="10" />
	</Editor>
</template>

<script setup>
	import { ref } from 'vue';
	import { ChartNoAxesColumn, MapPin, Megaphone } from '@lucide/vue';
	import { useAdmin } from '../navigation';
	import Editor from '../components/Editor.vue';
	import Field from '../components/Field.vue';
	import Tabs from '../components/Tabs.vue';

	defineProps({ page: Object });

	const { labels } = useAdmin();
	const current = ref('registration');
	const tabs = [
		{ key: 'registration', icon: MapPin },
		{ key: 'statistics', icon: ChartNoAxesColumn },
		{ key: 'announcement', icon: Megaphone },
	];
	const positions = ['lastSettedGalaxyPos', 'lastSettedSystemPos', 'lastSettedPlanetPos'];
	const counters = ['usersTotal', 'usersOnline', 'activeUsers', 'activeAlliance', 'statUpdate'];
</script>
