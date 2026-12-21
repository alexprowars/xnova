<template>
	<Editor
		v-slot="{ form }"
		:page="page"
		:title="labels.mailing"
		:confirm-text="labels.confirm_mailing"
		:submit-text="labels.send"
	>
		<Field :form="form" name="subject" />
		<Field :form="form" name="message" type="textarea" :rows="10" />
	</Editor>
</template>

<script setup>
	import Editor from '../components/Editor.vue';
	import Field from '../components/Field.vue';
	import { useAdmin } from '../navigation';

	defineProps({ page: Object });
	const { labels } = useAdmin();
</script>
