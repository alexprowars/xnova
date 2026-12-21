<template>
	<section class="panel">
		<header class="tools wrap">
			<h2>{{ labels.registrations }}</h2>
			<div class="segments end" role="group" :aria-label="labels.period">
				<button
					v-for="days in [7, 14, 30]"
					:key="days"
					type="button"
					:aria-pressed="period === days"
					@click="period = days"
				>
					{{ days }} {{ labels.days }}
				</button>
			</div>
		</header>

		<div class="registration-total">
			<strong>{{ total.toLocaleString(page.props.locale) }}</strong>
			<span>{{ dates[0] }} — {{ dates.at(-1) }}</span>
		</div>

		<div class="chart">
			<canvas ref="canvas" role="img" :aria-label="description"></canvas>
			<p v-if="!total">{{ labels.no_registrations }}</p>
		</div>
	</section>
</template>

<script setup>
	import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
	import { usePage } from '@inertiajs/vue3';
	import {
		CategoryScale,
		Chart,
		Filler,
		LineController,
		LineElement,
		LinearScale,
		PointElement,
		Tooltip,
	} from 'chart.js';
	import { useAdmin } from '../navigation';

	Chart.register(
		CategoryScale,
		LinearScale,
		LineController,
		LineElement,
		PointElement,
		Filler,
		Tooltip,
	);

	const props = defineProps({ registrations: Object });
	const { labels } = useAdmin();
	const page = usePage();
	const period = ref(14);
	const canvas = ref();
	let chart;

	const days = computed(() => Object.entries(props.registrations).slice(-period.value));
	const dates = computed(() => {
		const formatter = new Intl.DateTimeFormat(page.props.locale, {
			day: 'numeric',
			month: 'short',
		});

		return days.value.map(([date]) => formatter.format(new Date(date + 'T00:00:00')));
	});
	const counts = computed(() => days.value.map(([, count]) => count));
	const total = computed(() => counts.value.reduce((sum, count) => sum + count, 0));
	const description = computed(() =>
		dates.value.map((date, index) => date + ' — ' + counts.value[index]).join(', '),
	);

	const lineColor = '#5086eb';
	const ticks = {
		color: '#898894',
		font: { family: 'Inter Variable', size: 11 },
	};

	onMounted(() => {
		chart = new Chart(canvas.value, {
			type: 'line',
			data: {
				labels: dates.value,
				datasets: [
					{
						data: counts.value,
						label: labels.value.registrations,
						cubicInterpolationMode: 'monotone',
						fill: true,
						backgroundColor: '#5086eb14',
						borderColor: lineColor,
						borderWidth: 2.5,
						pointRadius: (context) => (context.dataIndex === period.value - 1 ? 4 : 0),
						pointHoverRadius: 5,
						pointBackgroundColor: '#fff',
						pointBorderColor: lineColor,
					},
				],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				animation: false,
				interaction: { mode: 'index', intersect: false },
				scales: {
					x: {
						border: { display: false },
						grid: { display: false },
						ticks: { ...ticks, maxTicksLimit: 6, maxRotation: 0, autoSkipPadding: 16 },
					},
					y: {
						beginAtZero: true,
						position: 'right',
						border: { display: false },
						grid: { color: '#8886982b', drawTicks: false },
						ticks: { ...ticks, maxTicksLimit: 4, padding: 8, precision: 0 },
					},
				},
				plugins: {
					tooltip: { padding: 10, displayColors: false },
				},
			},
		});
	});

	watch([dates, counts], () => {
		chart.data.labels = dates.value;
		chart.data.datasets[0].data = counts.value;
		chart.data.datasets[0].label = labels.value.registrations;
		chart.update();
	});

	onBeforeUnmount(() => chart?.destroy());
</script>
