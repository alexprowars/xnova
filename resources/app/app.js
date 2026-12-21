import { createInertiaApp, router } from '@inertiajs/vue3';
import i18n, { createLocalization, resolveLocale, setLocale } from './i18n.js';
import toastPlugin from './plugins/toast';
import { morph, number, time } from './utils/format.js';
import dayjs from 'dayjs';
import utc from 'dayjs/plugin/utc';
import timezone from 'dayjs/plugin/timezone';
import dayOfYear from 'dayjs/plugin/dayOfYear';
import weekOfYear from 'dayjs/plugin/weekOfYear';
import customParseFormat from 'dayjs/plugin/customParseFormat';
import relativeTime from 'dayjs/plugin/relativeTime';
import en from 'dayjs/locale/en';
import ru from 'dayjs/locale/ru';
import App from './App.vue';
import DefaultLayout from './layouts/DefaultLayout.vue';
import AdminLayout from './layouts/AdminLayout.vue';
import Vue3TouchEvents from 'vue3-touch-events'
import { putConfig, withModal } from '@inertiaui/modal-vue';
import { createState, StateSymbol } from '~/composables/useState.js';

dayjs.extend(utc);
dayjs.extend(timezone);
dayjs.extend(dayOfYear);
dayjs.extend(weekOfYear);
dayjs.extend(customParseFormat);
dayjs.extend(relativeTime);

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

if (typeof window !== 'undefined') {
	let reloadHistoryPage = false;

	window.addEventListener('popstate', (event) => {
		reloadHistoryPage = Boolean(event.state?.page);
	});

	router.on('navigate', () => {
		if (reloadHistoryPage) {
			reloadHistoryPage = false;
			router.reload();
		}
	});
}

createInertiaApp({
	title: (title) => (title ? `${title} - ${appName}` : appName),
	layout: (name) => {
		return name.startsWith('Admin/') ? AdminLayout : [App, DefaultLayout];
	},
	defaults: {
		visitOptions: (href, options) => {
			return {
				headers: {
					...options.headers,
					'Locale': i18n.global.locale.value,
				},
			};
		},
	},
	withApp(app, options) {
		const state = createState();
		const locale = resolveLocale(options.page.props?.state?.locale ?? options.page.props?.locale);
		const localization = options.ssr ? createLocalization(locale) : i18n;

		if (!options.ssr) {
			setLocale(locale);
		}

		app.provide(StateSymbol, state);

		app.use(localization);

		app.config.globalProperties.$morph = (value, ...titles) => {
			return morph(value, titles);
		};

		app.config.globalProperties.$formatDate = (value, format) => {
			const offset = state.user?.options?.timezone;
			const date = dayjs(value).locale(localization.global.locale.value);

			return (offset === null || offset === undefined || offset === ''
				? date.tz()
				: date.utcOffset(Number(offset))).format(format);
		};

		app.config.globalProperties.$formatNumber = number;
		app.config.globalProperties.$formatTime = (value, separator, full) => time(value, separator, full, localization.global.t);

		dayjs.locale(en, null, true);
		dayjs.locale(ru, null, true);

		app.use(Vue3TouchEvents, {
			touchHoldTolerance: 100,
		});

		if (!options.page.component.startsWith('Admin/')) {
			putConfig({
				// reCAPTCHA and toast notifications render outside the dialog.
				useNativeDialog: false,
				portal: '#game-modals',
				modal: {
					position: 'top',
				},
			});

			withModal(app, options);
		}

		app.use(toastPlugin);

		app.config.errorHandler = (error) => {
			console.error(error);
		}

		dayjs.locale(locale);
	},
	progress: {
		color: 'var(--accent-color)',
	},
});
