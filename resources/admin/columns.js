import { computed } from 'vue';
import { useLocalStorage, useMediaQuery } from '@vueuse/core';

const desktopColumns = {
	users: ['id', 'username', 'status', 'email', 'coordinates', 'race', 'onlinetime'],
	planets: ['id', 'name', 'user', 'coordinates', 'planet_type', 'related_body', 'last_active'],
	fleets: ['id', 'mission', 'ships', 'user', 'origin', 'destination', 'arrival'],
};

const mobileColumns = {
	users: ['id', 'username', 'status'],
	planets: ['name', 'coordinates'],
	fleets: ['mission', 'ships'],
	ai: ['user', 'active'],
	alliances: ['name', 'tag'],
	messages: ['user', 'message'],
	content: ['id', 'alias'],
	roles: ['id', 'name'],
};

export function useColumns(resource, columns) {
	const mobile = useMediaQuery('(max-width: 760px)');
	const key = computed(() => {
		const layout = mobile.value ? 'mobile' : 'desktop';

		return `xnova.admin.columns.${resource}.${layout}`;
	});

	const preferences = useLocalStorage(key, [], { writeDefaults: false });
	const visible = computed({
		get() {
			const selected = columns.filter((name) => preferences.value.includes(name));

			if (selected.length) {
				return selected;
			}

			const defaults = mobile.value ? mobileColumns : desktopColumns;
			const group = resource === 'moons' ? 'planets' : resource;

			return defaults[group] ?? columns;
		},
		set(value) {
			preferences.value = value;
		},
	});

	return visible;
}
