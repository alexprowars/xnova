import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
	Bot,
	FileText,
	Globe2,
	House,
	Mail,
	Megaphone,
	Moon,
	Orbit,
	Rocket,
	Settings2,
	ShieldCheck,
	Users,
	UsersRound,
} from '@lucide/vue';

export const icons = {
	dashboard: House,
	users: Users,
	planets: Globe2,
	moons: Moon,
	fleets: Rocket,
	alliances: UsersRound,
	ai: Bot,
	messages: Mail,
	mailing: Megaphone,
	content: FileText,
	roles: ShieldCheck,
	settings: Settings2,
	online: Orbit,
};

const groups = {
	universe: ['planets', 'moons', 'fleets', 'ai'],
	community: ['users', 'alliances', 'messages', 'mailing'],
	management: ['content', 'roles', 'settings'],
};

export function sectionUrl(key) {
	if (key === 'dashboard') {
		return '/admin';
	}

	if (key === 'mailing') {
		return '/admin/messages/mailing';
	}

	return '/admin/' + key;
}

export function useAdmin() {
	const page = usePage();
	const admin = computed(() => page.props.admin);
	const labels = computed(() => admin.value.labels);
	const can = (key) => admin.value.permissions.includes(key);
	const sectionLabel = (key) => (key === 'mailing' ? labels.value.mailing_short : labels.value[key]);
	const navigation = computed(() =>
		Object.entries(groups)
			.map(([group, items]) => ({ group, items: items.filter(can) }))
			.filter(({ items }) => items.length),
	);

	return { admin, labels, can, sectionLabel, navigation };
}
