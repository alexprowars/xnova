<template>
	<Tabs v-if="page.id" v-model="current" :items="tabs" />

	<Editor
		v-show="current === 'general'"
		:page="page"
		:title="page.title || labels.new_record"
		@reset="clearPhoto"
		v-slot="{ form }"
	>
		<div class="fields">
			<Field :form="form" name="name" />
			<Field :form="form" name="tag" />
			<Field :form="form" name="user_id" type="number" />
			<template v-if="page.id">
				<Field :form="form" name="web" type="url" />
				<Field :form="form" name="public" type="checkbox" wide />
				<label class="field wide">
					{{ labels.photo }}
					<img v-if="page.image" :src="page.image" :alt="labels.photo" class="photo" />
					<input
						ref="photoInput"
						type="file"
						accept="image/png,image/jpeg,image/webp"
						@change="form.photo = $event.target.files[0] || null"
					/>
					<small>{{ labels.upload_help }}</small>
				</label>
				<Field
					v-for="name in ['description', 'text', 'request']"
					:key="name"
					:name="name"
					:form="form"
					type="textarea"
				/>
			</template>
		</div>
	</Editor>

	<template v-if="current === 'members'">
		<DataTable :columns="['id', 'user', 'rank', 'leader', 'created_at']" :rows="page.rows.data">
			<template #rank="{ value }">{{ page.ranks[value] ?? labels.no_rank }}</template>
			<template #actions="{ row }">
				<button class="icon" :title="labels.rank" @click="change(row, 'rank')">
					<Badge />
				</button>
				<template v-if="!row.leader">
					<button class="icon" :title="labels.make_leader" @click="change(row, 'leader')">
						<Crown />
					</button>
					<button class="icon danger" :title="labels.delete" @click="change(row, 'delete')">
						<UserMinus />
					</button>
				</template>
			</template>
		</DataTable>
		<Pagination :rows="page.rows" />
	</template>
</template>

<script setup>
	import { computed, ref } from 'vue';
	import { Badge, Crown, Shield, UserMinus, Users } from '@lucide/vue';
	import { useAdmin } from '../navigation';
	import { useAction } from '../actions';
	import DataTable from '../components/DataTable.vue';
	import Editor from '../components/Editor.vue';
	import Field from '../components/Field.vue';
	import Pagination from '../components/Pagination.vue';
	import Tabs from '../components/Tabs.vue';

	const props = defineProps({ page: Object });
	const { labels } = useAdmin();
	const action = useAction();
	const photoInput = ref();
	const current = ref(props.page.rows?.current_page > 1 ? 'members' : 'general');
	const tabs = computed(() => [
		{ key: 'general', icon: Shield },
		{ key: 'members', icon: Users, count: props.page.rows?.total },
	]);

	function clearPhoto() {
		if (photoInput.value) {
			photoInput.value.value = '';
		}
	}

	function change(row, operation) {
		const title = operation === 'leader' ? labels.value.make_leader : labels.value[operation];
		const config = {
			title: title + ' · ' + (row.user?.text ?? '#' + row.id),
			url: '/admin/alliances/' + props.page.id + '/members/' + row.id,
			data: { action: operation },
			danger: operation === 'delete',
		};

		if (operation === 'rank') {
			config.data.rank = row.rank ?? '';
			config.fields = [
				{
					name: 'rank',
					options: { ...props.page.ranks, '': labels.value.no_rank },
				},
			];
		}

		action(config);
	}
</script>
