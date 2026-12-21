<template>
	<PageModal :title="$t('pages.messages.write.page_title')" v-slot="{ modal }">
		<div class="page-messages-write">
			<Link v-if="!modal" href="/messages" class="message-back"><MessageIcon name="back"/>{{ $t('pages.messages.form.back') }}</Link>
			<MessageForm :id="page.id" :to="page.to" :message="page.message"/>
		</div>
	</PageModal>
</template>

<script setup>
	import PageModal from '~/components/Dialogs/PageModal.vue';
	import MessageForm from '~/components/Page/Messages/Form.vue'
	import MessageIcon from '~/components/Page/Messages/MessageIcon.vue';
	import { Link } from '@inertiajs/vue3';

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