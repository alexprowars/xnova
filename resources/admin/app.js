import { createInertiaApp } from '@inertiajs/vue3';
import Layout from './Layout.vue';
import ErrorPage from './ErrorPage.vue';
import '@fontsource-variable/inter';
import './styles/base.css';
import './styles/layout.css';
import './styles/dashboard.css';
import './styles/tables.css';
import './styles/forms.css';

const pages = import.meta.glob('./pages/*.vue', { eager: true });

createInertiaApp({
	title: (title) => (title ? title + ' · XNova' : 'XNova'),
	resolve(name) {
		return name.startsWith('Errors/') ? ErrorPage : pages[`./pages/${name}.vue`].default;
	},
	layout: (name) => (name.startsWith('Errors/') ? null : Layout),
	progress: { color: 'var(--primary)', showSpinner: false },
});
