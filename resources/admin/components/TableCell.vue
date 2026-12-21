<template>
	<span v-if="value == null || value === ''" class="muted">—</span>
	<PlayerStatus v-else-if="column === 'status'" :status="value" />
	<span v-else-if="typeof value === 'boolean'" class="status" :class="{ online: value }">
		{{ value ? labels.yes : labels.no }}
	</span>
	<MessagePreview v-else-if="column === 'message'" :url="value" />
	<details v-else-if="value.tooltip || (typeof value === 'string' && value.length > 100)">
		<summary>{{ value.tooltip ? value.text : value.slice(0, 40) + '…' }}</summary>
		<pre>{{ value.tooltip || value }}</pre>
	</details>
	<component
		v-else-if="typeof value === 'object'"
		:is="value.url ? Link : 'span'"
		:href="value.url || undefined"
		class="record"
	>
		<Portrait v-if="'portrait' in value" :id="value.id" :name="value.text" :src="value.portrait" />
		{{ value.text }}
		<small v-if="value.url">#{{ value.id }}</small>
	</component>
	<component
		v-else-if="column === primaryColumns[resource]"
		:is="row.editable === false ? 'span' : Link"
		:href="row.editable === false ? undefined : sectionUrl(resource) + '/' + row.id + '/edit'"
		class="record primary-record"
	>
		<Portrait v-if="'portrait' in row" :id="row.id" :name="value" :src="row.portrait" />
		<span class="record-label">
			<span :title="value">{{ value }}</span>
			<PlayerStatus v-if="detail === 'status'" :status="row.status" />
			<small v-else-if="detail === 'email'" :title="row.email">{{ row.email }}</small>
		</span>
	</component>
	<span v-else-if="column === 'email'" class="email" :title="value">{{ value }}</span>
	<span v-else-if="column === 'race'" class="race">
		<RaceIcon :code="row.race_id" />
		{{ value }}
	</span>
	<span v-else-if="['tag', 'strategy', 'planet_type', 'guard_name'].includes(column)" class="tag">
		{{ value }}
	</span>
	<span v-else-if="isTimestamp" class="timestamp-cell">
		{{ value.slice(0, 10) }}
		<span>{{ value.slice(11) }}</span>
	</span>
	<template v-else>{{ value }}</template>
</template>

<script setup>
	import { computed } from 'vue';
	import { Link } from '@inertiajs/vue3';
	import RaceIcon from '~/components/RaceIcon.vue';
	import { sectionUrl, useAdmin } from '../navigation';
	import MessagePreview from './MessagePreview.vue';
	import PlayerStatus from './PlayerStatus.vue';
	import Portrait from './Portrait.vue';

	const props = defineProps({
		row: Object,
		column: String,
		resource: String,
		value: [String, Number, Boolean, Object],
		detail: String,
	});

	const { labels } = useAdmin();
	const primaryColumns = {
		users: 'username',
		planets: 'name',
		moons: 'name',
		alliances: 'name',
		roles: 'name',
		content: 'alias',
	};

	const isTimestamp = computed(
		() =>
			typeof props.value === 'string' &&
			/^\d{2}\.\d{2}\.\d{4} \d{2}:\d{2}:\d{2}$/.test(props.value),
	);
</script>
