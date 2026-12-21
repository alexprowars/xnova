<template>
	<Editor
		:page="page"
		:title="page.user?.text || labels.ai"
		:description="page.id ? '' : labels.bot_help"
		v-slot="{ form }"
	>
		<Link v-if="page.user?.url" :href="page.user.url" class="button">
			<UserRound />
			{{ labels.profile }}
			<ArrowUpRight />
		</Link>
		<Field :form="form" name="strategy" :options="page.strategies" />
		<Field :form="form" name="active" type="checkbox" />
	</Editor>
</template>

<script setup>
	import { Link } from '@inertiajs/vue3';
	import { ArrowUpRight, UserRound } from '@lucide/vue';
	import { useAdmin } from '../navigation';
	import Editor from '../components/Editor.vue';
	import Field from '../components/Field.vue';

	defineProps({ page: Object });
	const { labels } = useAdmin();
</script>
