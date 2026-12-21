<template>
	<Tabs v-if="page.id" v-model="current" :items="tabs">
		<Link :href="base + '/logs'">
			<History />
			{{ labels.logs }}
		</Link>
	</Tabs>

	<Editor
		v-show="current === 'profile' || current === 'officers'"
		v-slot="{ form }"
		:page="page"
		:title="editorTitle"
		:description="current === 'officers' ? labels.server_time : ''"
	>
		<template v-if="current === 'profile'">
			<div v-if="page.id" class="identity">
				<Portrait :name="page.title" :id="page.id" :src="page.portrait" />
				<div>
					<h2>{{ page.title }}</h2>
					<small>#{{ page.id }} · {{ page.values.email }}</small>
				</div>
			</div>
			<div class="fields">
				<Field :form="form" name="username" />
				<Field :form="form" name="email" type="email" />
				<Field
					:form="form"
					name="password"
					type="password"
					:help="page.id ? labels.password_help : labels.password_new"
					wide
				/>
			</div>
			<section v-if="page.id">
				<h2>{{ labels.details }}</h2>
				<div class="fields">
					<Field :form="form" name="race" :options="page.races" />
					<Field
						:form="form"
						name="sex"
						:options="[labels.sex_0, labels.sex_1, labels.sex_2]"
					/>
					<Field :form="form" name="locale" :options="{ ru: 'Русский', en: 'English' }" />
					<Field :form="form" name="credits" type="number" />
					<Field :form="form" name="avatar" type="number" />
					<Field :form="form" name="about" type="textarea" />
					<Choices v-if="can('roles')" :form="form" name="roles" :options="page.roles" />
				</div>
			</section>
		</template>

		<div v-else class="fields">
			<Field
				v-for="name in page.officers"
				:key="name"
				:form="form"
				:name="name"
				type="datetime-local"
			/>
		</div>
	</Editor>

	<template v-if="page.id">
		<DataTable
			v-if="current === 'planets'"
			:rows="page.planets"
			:columns="['id', 'name', 'coordinates', 'planet_type']"
		/>
		<LevelTable
			v-else-if="current === 'research'"
			:rows="page.research"
			:url="base + '/research'"
		/>
		<div v-else-if="current === 'actions'" class="editor panel">
			<h2>{{ page.title }}</h2>
			<dl class="facts">
				<div v-for="key in ['blocked_at', 'vacation', 'delete_time']" :key="key">
					<dt>{{ labels[key] }}</dt>
					<dd>{{ page.status[key] || '—' }}</dd>
				</div>
			</dl>
			<div class="tools wrap">
				<RecordActions
					resource="users"
					:row="{ id: page.id, status: page.status.blocked ? 'blocked' : null }"
					editing
				/>
			</div>
		</div>
		<div v-if="current === 'profile' && Object.keys(page.links).length" class="linked tools wrap">
			<Link v-for="(item, key) in page.links" :key="key" class="button" :href="item.url">
				<component :is="icons[key]" />
				{{ labels[key] }}
				<span class="count">{{ item.text }}</span>
			</Link>
		</div>
	</template>
</template>

<script setup>
	import { computed, ref } from 'vue';
	import { Link } from '@inertiajs/vue3';
	import { FlaskConical, Globe2, History, ShieldCheck, UserRound, UsersRound } from '@lucide/vue';
	import { useAdmin, icons } from '../navigation';
	import Choices from '../components/Choices.vue';
	import DataTable from '../components/DataTable.vue';
	import Editor from '../components/Editor.vue';
	import Field from '../components/Field.vue';
	import LevelTable from '../components/LevelTable.vue';
	import Portrait from '../components/Portrait.vue';
	import RecordActions from '../components/RecordActions.vue';
	import Tabs from '../components/Tabs.vue';

	const props = defineProps({ page: Object });
	const { labels, can } = useAdmin();
	const current = ref('profile');
	const editorTitle = computed(() => {
		if (!props.page.id) {
			return labels.value.new_record;
		}

		return current.value === 'officers' ? labels.value.officers : '';
	});

	const base = computed(() => '/admin/users/' + props.page.id);
	const tabs = computed(() => [
		{ key: 'profile', icon: UserRound },
		{ key: 'officers', icon: UsersRound },
		{ key: 'planets', icon: Globe2, count: props.page.planets?.length },
		{ key: 'research', icon: FlaskConical },
		{ key: 'actions', icon: ShieldCheck },
	]);
</script>
