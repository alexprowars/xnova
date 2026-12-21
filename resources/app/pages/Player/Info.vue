<template>
	<PageModal :title="$t('pages.players.meta_info_title')">
		<PlayerInfo :item="page"/>
	</PageModal>
</template>

<script setup>
	import PageModal from '~/components/Dialogs/PageModal.vue';
	import PlayerInfo from '~/components/Page/Players/Info.vue';

	defineOptions({
		layout: {
			view: {
				resources: false,
			}
		}
	});

	defineProps({
		page: Object,
	});
</script>
