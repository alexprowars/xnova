<template>
	<PageModal>
		<div class="game-page page-error">
			<section class="error-notice" role="alert">
				<AlertIcon aria-hidden="true"/>
				<div class="game-prose" v-html="page.message"></div>
			</section>
		</div>
	</PageModal>
</template>

<script setup>
	import PageModal from '~/components/Dialogs/PageModal.vue';
	import AlertIcon from '~/images/icons/alert.svg?component';

	defineProps({
		page: Object,
	});
</script>