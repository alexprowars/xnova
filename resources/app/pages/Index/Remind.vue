<template>
	<PageModal :title="$t('pages.auth.recovery')">
		<RemindForm/>
	</PageModal>
</template>

<script setup>
	import PageModal from '~/components/Dialogs/PageModal.vue';
	import RemindForm from '~/components/Page/Index/RemindForm.vue';
</script>