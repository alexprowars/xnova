<template>
	<PageModal :title="page.title">
		<ContentBody :title="page.title" :body="page.body"/>
	</PageModal>
</template>

<script setup>
	import PageModal from '~/components/Dialogs/PageModal.vue';
	import ContentBody from '~/components/Page/Content/Body.vue';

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