<template>
	<template v-if="row.editable !== false">
		<Link
			v-if="!editing && !['fleets', 'messages'].includes(resource)"
			:href="url + '/edit'"
			class="icon"
			:title="labels.edit"
		>
			<Pencil />
		</Link>
		<button
			v-for="key in actions"
			:key="key"
			type="button"
			:class="[editing ? 'button' : 'icon', { danger: key === 'delete' || key === 'ban' }]"
			:title="labels[key]"
			@click="open(key)"
		>
			<component :is="icons[key]" />
			<template v-if="editing">{{ labels[key] }}</template>
		</button>
	</template>
</template>

<script setup>
	import { computed } from 'vue';
	import { Link } from '@inertiajs/vue3';
	import { Ban, CircleCheck, Pencil, Plane, Trash2, Undo2, Zap } from '@lucide/vue';
	import { sectionUrl, useAdmin } from '../navigation';
	import { useAction } from '../actions';

	const props = defineProps({
		resource: String,
		row: Object,
		editing: Boolean,
	});

	const { admin, can, labels } = useAdmin();
	const action = useAction();
	const url = computed(() => sectionUrl(props.resource) + '/' + props.row.id);
	const icons = {
		ban: Ban,
		unban: CircleCheck,
		vacation: Plane,
		delete: Trash2,
		return: Undo2,
		accelerate: Zap,
	};

	const actions = computed(() => {
		switch (props.resource) {
			case 'users':
				return playerActions();
			case 'fleets':
				return props.row.can_return
					? ['accelerate', 'return', 'delete']
					: ['accelerate', 'delete'];
			case 'messages':
			case 'planets':
			case 'moons':
				return ['delete'];
			default:
				return [];
		}
	});

	function playerActions() {
		const items = [];
		const protectedAccount = [1, admin.value.id].includes(props.row.id);
		const blocked = props.row.status === 'blocked';

		if (blocked && can('users-unblock')) {
			items.push('unban');
		} else if (!blocked && !protectedAccount && can('users-block')) {
			items.push('ban');
		}

		if (props.editing) {
			items.push('vacation');
			if (!protectedAccount) {
				items.push('delete');
			}
		}

		return items;
	}

	function open(key) {
		const config = {
			title: labels.value[key] + ' · #' + props.row.id,
			url: url.value + '/actions',
			fields: [],
			data: { action: key },
			danger: ['delete', 'ban'].includes(key),
		};

		if (['ban', 'vacation'].includes(key)) {
			config.data.until = '';
			config.fields.push({ name: 'until', type: 'datetime-local' });
		}

		if (key === 'ban') {
			config.data.reason = '';
			config.fields.push({ name: 'reason' });
		}

		if (key === 'delete' && ['users', 'planets', 'moons'].includes(props.resource)) {
			config.data.immediate = false;
			config.fields.push({ name: 'immediate', type: 'checkbox' });
			config.description = labels.value.delete_help;
		}

		if (['planets', 'moons'].includes(props.resource)) {
			config.url = url.value + '/delete';
		}

		if (props.resource === 'messages') {
			config.url = url.value;
			config.method = 'delete';
		}

		action(config);
	}
</script>
