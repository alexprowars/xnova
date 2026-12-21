<template>
	<Editor
		:page="page"
		:title="page.title || labels.new_record"
		:description="labels.access_help"
		v-slot="{ form }"
	>
		<div class="fields">
			<Field :form="form" name="name" />
			<Field
				:form="form"
				name="guard_name"
				:options="{ web: 'web', api: 'api' }"
				:disabled="!!page.id"
				@change="form.permissions = []"
			/>
			<Choices
				name="permissions"
				:options="page.permissions[form.guard_name] || {}"
				:form="form"
			/>
		</div>
	</Editor>
</template>

<script setup>
	import { useAdmin } from '../navigation';
	import Choices from '../components/Choices.vue';
	import Editor from '../components/Editor.vue';
	import Field from '../components/Field.vue';

	defineProps({ page: Object });
	const { labels } = useAdmin();
</script>
