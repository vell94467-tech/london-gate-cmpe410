<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import Icon from '../../../Components/Icon.vue';
import { useBooks } from '../../../lib/accounting';
import { date } from '../../../lib/format';

const props = defineProps({ inquiries: Object, filters: Object, counts: Object });
const { t, url } = useBooks();
const statuses = { new: 'New', contacted: 'Contacted', closed: 'Closed' };
const filters = useForm({ search: props.filters.search, status: props.filters.status });
const search = () => filters.get(url('/visa-inquiries'), { preserveState: true, preserveScroll: true, replace: true });
const selected = ref(null);
const dialog = ref(null);
const form = useForm({ follow_up_status: 'new', follow_up_notes: '' });
const edit = async inquiry => {
    selected.value = inquiry;
    form.clearErrors();
    form.follow_up_status = inquiry.follow_up_status;
    form.follow_up_notes = inquiry.follow_up_notes || '';
    await nextTick();
    dialog.value.showModal();
};
const save = () => form.post(url('/visa-inquiries/' + selected.value.id), {
    preserveScroll: true,
    onSuccess: () => dialog.value.close(),
});
</script>

<template>
    <Head :title="t('Visa inquiries')" />
    <AdminLayout title="Visa inquiries">
        <div class="bk-title">
            <div><h1>{{ t('Visa inquiries') }}</h1><p>{{ t('Call customers and keep track of visa inquiries from your website.') }}</p></div>
            <span class="bk-status draft">{{ counts.new || 0 }} {{ t('New') }}</span>
        </div>
        <section class="bk-panel">
            <form class="bk-toolbar bk-inquiry-filters" @submit.prevent="search">
                <label class="bk-field"><span>{{ t('Search') }}</span><input v-model="filters.search" type="search" maxlength="100" :placeholder="t('Name, phone, visa or reference')" /></label>
                <label class="bk-field"><span>{{ t('Follow-up status') }}</span><select v-model="filters.status" @change="search"><option value="">{{ t('All inquiries') }}</option><option v-for="(label, value) in statuses" :key="value" :value="value">{{ t(label) }} ({{ counts[value] || 0 }})</option></select></label>
                <button class="bk-button" :disabled="filters.processing"><Icon name="search" :size="15" />{{ t('Search') }}</button>
            </form>
            <div class="bk-inquiry-list">
                <article v-for="inquiry in inquiries.data" :key="inquiry.id" class="bk-inquiry-card">
                    <div class="bk-inquiry-heading"><div><small>{{ inquiry.reference_number || '#' + inquiry.id }} · {{ date(inquiry.created_at) }}</small><h2>{{ inquiry.applicant_name }}</h2></div><span class="bk-status" :class="inquiry.follow_up_status === 'new' ? 'draft' : inquiry.follow_up_status === 'contacted' ? 'posted' : 'void'">{{ t(statuses[inquiry.follow_up_status]) }}</span></div>
                    <dl class="bk-inquiry-details">
                        <div><dt>{{ t('Visa') }}</dt><dd><strong>{{ inquiry.catalogue_name || inquiry.country }}</strong><small>{{ inquiry.catalogue_type || inquiry.visa_type }}</small></dd></div>
                        <div><dt>{{ t('Phone number') }}</dt><dd><a v-if="inquiry.call_url" :href="inquiry.call_url" dir="ltr">{{ inquiry.phone }}</a><span v-else dir="ltr">{{ inquiry.phone || '—' }}</span></dd></div>
                    </dl>
                    <p v-if="inquiry.notes" class="bk-inquiry-note"><strong>{{ t('Customer message') }}</strong>{{ inquiry.notes }}</p>
                    <p v-if="inquiry.follow_up_notes" class="bk-inquiry-note internal"><strong>{{ t('Internal notes') }}</strong>{{ inquiry.follow_up_notes }}</p>
                    <div class="bk-inquiry-actions"><a v-if="inquiry.call_url" :href="inquiry.call_url" class="bk-button primary"><Icon name="phone" :size="15" />{{ t('Call customer') }}</a><button class="bk-button" @click="edit(inquiry)">{{ t('Update follow-up') }}</button><small v-if="inquiry.followed_up_at">{{ t('Last updated') }}: {{ date(inquiry.followed_up_at) }}</small></div>
                </article>
                <div v-if="!inquiries.data.length" class="bk-empty"><Icon name="mail" :size="28" /><p>{{ t('No visa inquiries found.') }}</p></div>
            </div>
            <div v-if="inquiries.last_page > 1" class="bk-toolbar bk-inquiry-pagination"><Link v-if="inquiries.prev_page_url" :href="inquiries.prev_page_url" class="bk-button" preserve-scroll>{{ t('Previous') }}</Link><span>{{ inquiries.current_page }} / {{ inquiries.last_page }}</span><Link v-if="inquiries.next_page_url" :href="inquiries.next_page_url" class="bk-button" preserve-scroll>{{ t('Next') }}</Link></div>
        </section>
        <dialog ref="dialog" class="bk-modal-card bk-native-dialog" aria-labelledby="follow-up-title" @close="selected = null">
            <form v-if="selected" @submit.prevent="save">
                <h2 id="follow-up-title">{{ t('Update follow-up') }}</h2>
                <p>{{ selected.applicant_name }} · {{ selected.catalogue_name || selected.country }}</p>
                <div class="bk-fields">
                    <label class="bk-field full"><span>{{ t('Follow-up status') }}</span><select v-model="form.follow_up_status"><option v-for="(label, value) in statuses" :key="value" :value="value">{{ t(label) }}</option></select></label>
                    <label class="bk-field full"><span id="follow-up-notes-label">{{ t('Internal notes') }}</span><textarea v-model="form.follow_up_notes" maxlength="5000" aria-labelledby="follow-up-notes-label" aria-describedby="follow-up-notes-help" /><small id="follow-up-notes-help">{{ t('Only staff can see these notes.') }}</small></label>
                </div>
                <div v-if="form.hasErrors" class="bk-errors" role="alert"><p v-for="(error, key) in form.errors" :key="key">{{ error }}</p></div>
                <div class="bk-form-actions"><button type="button" class="bk-button" @click="dialog.close()">{{ t('Cancel') }}</button><button class="bk-button primary" :disabled="form.processing">{{ t(form.processing ? 'Saving…' : 'Save') }}</button></div>
            </form>
        </dialog>
    </AdminLayout>
</template>
