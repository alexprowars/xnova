<template>
	<Head :title="title" />
	<div class="shell" :class="{ compact, expanded }" @keydown.esc="expanded = false">
		<button
			v-if="expanded"
			class="backdrop"
			:aria-label="labels.close"
			@click="expanded = false"
		></button>
		<aside :inert="mobile && !expanded">
			<header class="brand">
				<Link href="/admin">
					<img :src="brandLogo" width="117" height="36" alt="XNova" />
				</Link>
				<button
					class="icon end"
					:title="compact ? labels.expand : labels.collapse"
					@click="toggleMenu"
				>
					<X v-if="mobile" />
					<PanelLeft v-else />
				</button>
			</header>

			<button class="sidebar-search" :title="labels.search_menu" @click="search.open()">
				<Search />
				<span class="caption">{{ labels.search }}</span>
				<kbd class="caption end">{{ shortcut }}</kbd>
			</button>

			<nav class="sections" :aria-label="labels.menu">
				<Link
					href="/admin"
					:aria-current="resource === 'dashboard' ? 'page' : null"
					:title="labels.dashboard"
				>
					<House />
					<span class="caption">{{ labels.dashboard }}</span>
				</Link>
				<section v-for="{ group, items } in navigation" :key="group">
					<button
						class="group-label caption"
						:aria-expanded="!folded[group]"
						@click="folded[group] = !folded[group]"
					>
						{{ labels[group] }}
						<ChevronDown />
					</button>
					<template v-if="!folded[group] || (compact && !mobile)">
						<Link
							v-for="key in items"
							:key="key"
							:href="sectionUrl(key)"
							:title="sectionLabel(key)"
							:aria-current="resource === key ? 'page' : null"
						>
							<component :is="icons[key]" />
							<span class="caption">{{ sectionLabel(key) }}</span>
						</Link>
					</template>
				</section>
			</nav>

			<a href="/overview" class="account" :title="labels.back_game">
				<Portrait :name="admin.username" :src="admin.portrait" />
				<span class="caption">
					{{ admin.username }}
					<small>{{ labels.back_game }}</small>
				</span>
				<ArrowUpRight class="caption end" />
			</a>
		</aside>

		<main :inert="mobile && expanded" scroll-region>
			<header class="topbar">
				<button v-if="mobile" class="icon" :aria-label="labels.menu" @click="expanded = true">
					<Menu />
				</button>
				<div class="crumbs">
					<Link v-if="detail" :href="sectionUrl(resource)" :title="sectionLabel(resource)">
						<ArrowLeft v-if="mobile" />
						<template v-else>{{ sectionLabel(resource) }}</template>
					</Link>
					<ChevronRight v-if="detail && !mobile" />
					<h1>{{ title }}</h1>
					<span v-if="page.component === 'Listing'" class="result-count">
						{{ page.props.page.rows.total.toLocaleString(page.props.locale) }}
					</span>
				</div>
				<div class="tools end">
					<button
						v-if="mobile"
						class="icon"
						:title="labels.search_menu"
						@click="search.open()"
					>
						<Search />
					</button>
					<div id="page-tools"></div>
					<button class="button language" :title="labels.language" @click="toggleLanguage">
						<Languages />
						{{ page.props.locale.toUpperCase() }}
					</button>
					<button
						class="button icon"
						:title="light ? labels.dark : labels.light"
						@click="light = !light"
					>
						<Sun v-if="light" />
						<Moon v-else />
					</button>
				</div>
			</header>
			<div class="page-content">
				<slot />
			</div>
		</main>

		<QuickSearch ref="search" />
		<ActionDialog v-if="action" :action="action" @close="action = null" />
		<Transition>
			<div v-if="notice" class="notice" role="status">
				<CircleCheck />
				{{ notice }}
			</div>
		</Transition>
	</div>
</template>

<script setup>
	import { computed, reactive, ref, watch } from 'vue';
	import { Head, Link, router, usePage } from '@inertiajs/vue3';
	import { useEventListener, useMediaQuery, useStorage, useTimeoutFn } from '@vueuse/core';
	import {
		ArrowLeft,
		ArrowUpRight,
		ChevronDown,
		ChevronRight,
		CircleCheck,
		House,
		Languages,
		Menu,
		Moon,
		PanelLeft,
		Search,
		Sun,
		X,
	} from '@lucide/vue';
	import brandLogo from '~/images/brand.png';
	import { icons, sectionUrl, useAdmin } from './navigation';
	import { provideAction } from './actions';
	import ActionDialog from './components/ActionDialog.vue';
	import Portrait from './components/Portrait.vue';
	import QuickSearch from './components/QuickSearch.vue';

	const { admin, labels, navigation, sectionLabel } = useAdmin();
	const page = usePage();
	const action = provideAction();
	const resource = computed(() => page.props.page.resource);
	const detail = computed(
		() => !['Dashboard', 'Listing', 'Settings', 'Mailing'].includes(page.component),
	);
	const title = computed(() => {
		const data = page.props.page;

		if (!detail.value) {
			return labels.value[resource.value];
		}

		return data.id ? [data.title, '#' + data.id].filter(Boolean).join(' ') : labels.value.create;
	});

	const folded = reactive({});
	const expanded = ref(false);
	const compact = useStorage('xnova.admin.compact', false);
	const light = useStorage('xnova.admin.light', false);
	const mobile = useMediaQuery('(max-width: 760px)');
	const search = ref();
	const shortcut = /Mac/.test(navigator.platform) ? '⌘ K' : 'Ctrl K';
	const notice = ref('');
	const { start: hideNotice } = useTimeoutFn(
		() => {
			notice.value = '';
		},
		3200,
		{ immediate: false },
	);

	watch(
		light,
		(value) => {
			document.documentElement.dataset.theme = value ? 'light' : 'dark';
		},
		{ immediate: true },
	);

	watch(
		() => page.props.locale,
		(value) => {
			document.documentElement.lang = value;
		},
		{ immediate: true },
	);

	watch(
		() => page.props.admin,
		(value) => {
			expanded.value = false;
			notice.value = value?.notice;

			if (notice.value) {
				hideNotice();
			}
		},
		{ immediate: true },
	);

	useEventListener(window, 'keydown', (event) => {
		if (
			(event.metaKey || event.ctrlKey) &&
			event.code === 'KeyK' &&
			!document.querySelector('dialog[open]')
		) {
			event.preventDefault();
			search.value.open();
		}
	});

	function toggleMenu() {
		if (mobile.value) {
			expanded.value = false;
		} else {
			compact.value = !compact.value;
		}
	}

	function toggleLanguage() {
		const locale = page.props.locale === 'ru' ? 'en' : 'ru';
		router.post('/admin/locale', { locale }, { preserveScroll: true });
	}
</script>
