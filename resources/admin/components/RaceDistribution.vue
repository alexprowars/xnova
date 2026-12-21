<template>
	<section class="panel distribution">
		<header class="tools">
			<h2>{{ labels.by_race }}</h2>
			<span class="count end">{{ total.toLocaleString(page.props.locale) }}</span>
		</header>

		<ul>
			<li v-for="race in races" :key="race.id" :class="'race-' + race.id">
				<span class="race">
					<RaceIcon v-if="race.id" :code="race.id" />
					<CircleDashed v-else />
					{{ race.name }}
				</span>
				<span class="race-track" aria-hidden="true">
					<span :style="{ width: (total ? race.total / total : 0) * 100 + '%' }"></span>
				</span>
				<span>{{ race.total.toLocaleString(page.props.locale) }}</span>
			</li>
		</ul>
	</section>
</template>

<script setup>
	import { usePage } from '@inertiajs/vue3';
	import { CircleDashed } from '@lucide/vue';
	import RaceIcon from '~/components/RaceIcon.vue';
	import { useAdmin } from '../navigation';

	defineProps({
		races: Array,
		total: Number,
	});

	const { labels } = useAdmin();
	const page = usePage();
</script>
