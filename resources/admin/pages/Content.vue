<template>
	<Tabs v-model="language" :items="tabs" />
	<Editor :page="page" :title="page.title || labels.new_record" v-slot="{ form }">
		<Field :form="form" name="alias" />
		<Field :form="form" :name="'title_' + language" />
		<Field :form="form" :name="'html_' + language" type="textarea" :rows="16" />
	</Editor>
</template>

<script setup>
	import { ref } from 'vue';
	import { Languages } from '@lucide/vue';
	import { useAdmin } from '../navigation';
	import Editor from '../components/Editor.vue';
	import Field from '../components/Field.vue';
	import Tabs from '../components/Tabs.vue';

	defineProps({ page: Object });
	const { labels } = useAdmin();
	const language = ref('ru');
	const tabs = [
		{ key: 'ru', icon: Languages },
		{ key: 'en', icon: Languages },
	];
</script>
