<template>
	<PageModal :title="page.item['name']">
		<InfoContent :item="page.item"/>
	</PageModal>
</template>

<script setup>
	import PageModal from '~/components/Dialogs/PageModal.vue';
	import InfoContent from '~/components/Page/Info/Content.vue';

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