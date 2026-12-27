<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import Icon from '../../../Components/Icon.vue';
import { useBooks } from '../../../lib/accounting';

const props = defineProps({ banners: Array });
const { t, url, page } = useBooks();
const absolute = path => (page.props.baseUrl || '') + path;
const editing = ref(null);
const busy = ref(false);
const fileInput = ref(null);
const localPreview = ref('');
const form = useForm({ name: '', alt_text: '', is_active: true, image: null });
const preview = computed(() => localPreview.value || (editing.value ? absolute(editing.value.image) : ''));
const revokePreview = () => {
    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
    localPreview.value = '';
};
watch(() => form.image, file => {
    revokePreview();
    if (file) localPreview.value = URL.createObjectURL(file);
});
onBeforeUnmount(revokePreview);
const edit = banner => {
    editing.value = banner;
    form.name = banner?.name || '';
    form.alt_text = banner?.alt || '';
    form.is_active = banner ? banner.is_active : true;
    form.image = null;
    form.clearErrors();
    if (fileInput.value) fileInput.value.value = '';
};
const save = () => form.post(url(editing.value ? `/banners/${editing.value.id}` : '/banners'), {
    forceFormData: true, preserveScroll: true, onSuccess: () => edit(null),
});
const action = (path, data, method = 'post') => {
    if (busy.value || form.processing) return;
    busy.value = true;
    router[method](url(path), ...(method === 'delete' ? [] : [data]), {
        preserveScroll: true,
        onSuccess: () => { if (method === 'delete' && editing.value?.id === data.id) edit(null); },
        onFinish: () => { busy.value = false; },
    });
};
const toggle = banner => action(`/banners/${banner.id}`, { name: banner.name, alt_text: banner.alt, is_active: !banner.is_active });
const remove = banner => {
    if (window.confirm(t('Remove this banner photo?'))) action(`/banners/${banner.id}`, { id: banner.id }, 'delete');
};
</script>

<template>
    <Head :title="t('Homepage banners')" />
    <AdminLayout title="Homepage banners">
        <div class="bk-title banner-title">
            <div><h1>{{ t('Homepage banners') }}</h1><p>{{ t('Manage the photos in your homepage slideshow.') }}</p></div>
            <Link :href="absolute('/')" target="_blank" rel="noopener" class="bk-button">{{ t('View homepage') }}<Icon name="arrow" :size="16" /></Link>
        </div>

        <section class="bk-panel">
            <div class="bk-panel-head"><h2>{{ t(editing ? 'Edit photo' : 'Add photo') }}</h2><button v-if="editing" type="button" class="bk-button small" :disabled="form.processing" @click="edit(null)">{{ t('Cancel') }}</button></div>
            <form class="bk-panel-body banner-editor" @submit.prevent="save">
                <div class="banner-preview"><img v-if="preview" :src="preview" :alt="form.alt_text" /><div v-else class="banner-placeholder"><Icon name="image" :size="36" /><span>{{ t('Choose a banner photo') }}</span></div></div>
                <div class="banner-fields">
                    <label class="bk-field"><span>{{ t('Photo name') }}</span><input v-model="form.name" maxlength="100" required /><small v-if="form.errors.name" class="lg-error">{{ form.errors.name }}</small></label>
                    <label class="bk-field"><span>{{ t('Image description') }}</span><input v-model="form.alt_text" maxlength="255" required /><small>{{ t('Describe the scenery for visitors using screen readers.') }}</small><small v-if="form.errors.alt_text" class="lg-error">{{ form.errors.alt_text }}</small></label>
                    <label class="bk-field"><span>{{ t(editing ? 'Replace photo (optional)' : 'Banner photo') }}</span><input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" :required="!editing" @change="form.image = $event.target.files[0] || null" /><small>{{ t('JPG, PNG or WebP, up to 2 MB. Minimum 800 × 400; 1600 × 900 recommended.') }}</small><small v-if="form.errors.image" class="lg-error">{{ form.errors.image }}</small></label>
                    <label class="banner-checkbox"><input v-model="form.is_active" type="checkbox" />{{ t('Visible on homepage') }}</label>
                    <div v-if="form.progress" role="status">{{ t('Upload') }} {{ form.progress.percentage }}%</div>
                    <div class="bk-form-actions"><button type="submit" class="bk-button primary" :disabled="form.processing || busy">{{ t(form.processing ? 'Saving…' : 'Save photo') }}<Icon name="check" :size="16" /></button></div>
                </div>
            </form>
        </section>

        <p class="banner-help">{{ t('Photos appear in this order. If all photos are hidden or removed, the original lake photo is shown.') }}</p>
        <div class="banner-grid">
            <article v-for="(banner, index) in banners" :key="banner.id" class="bk-panel banner-card" :data-banner-id="banner.id">
                <img :src="absolute(banner.image)" :alt="banner.alt" loading="lazy" />
                <div class="bk-panel-body">
                    <div class="banner-card-title"><h2>{{ index + 1 }}. {{ banner.name }}</h2><span :class="['banner-status', { hidden: !banner.is_active }]">{{ t(banner.is_active ? 'Visible' : 'Hidden') }}</span></div>
                    <p>{{ banner.alt }}</p>
                    <div class="banner-card-actions">
                        <button type="button" class="bk-button small" :disabled="busy || form.processing" :aria-label="t('Edit photo') + ': ' + banner.name" @click="edit(banner)">{{ t('Edit') }}</button>
                        <button type="button" class="bk-button small" :disabled="busy || form.processing" @click="toggle(banner)">{{ t(banner.is_active ? 'Hide photo' : 'Show photo') }}</button>
                        <button type="button" class="bk-button small" :disabled="index === 0 || busy || form.processing" :aria-label="t('Move earlier') + ': ' + banner.name" @click="action(`/banners/${banner.id}/move`, { direction: 'up' })"><Icon name="chevron" :size="16" class="banner-up" /></button>
                        <button type="button" class="bk-button small" :disabled="index === banners.length - 1 || busy || form.processing" :aria-label="t('Move later') + ': ' + banner.name" @click="action(`/banners/${banner.id}/move`, { direction: 'down' })"><Icon name="chevron" :size="16" class="banner-down" /></button>
                        <button type="button" class="bk-button small danger" :disabled="busy || form.processing" :aria-label="t('Remove photo') + ': ' + banner.name" @click="remove(banner)"><Icon name="close" :size="16" /></button>
                    </div>
                </div>
            </article>
        </div>
    </AdminLayout>
</template>

<style scoped>
.banner-title { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between; }
.banner-editor { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr); gap: 28px; align-items: start; }
.banner-preview { background: #f0eee8; border-radius: 7px; overflow: hidden; aspect-ratio: 16 / 9; }
.banner-preview img, .banner-card > img { width: 100%; height: 100%; object-fit: cover; }
.banner-placeholder { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; color: #7b684d; }
.banner-fields { display: grid; gap: 16px; min-width: 0; }
.banner-fields input[type="file"] { max-width: 100%; }
.banner-checkbox { display: flex; align-items: center; gap: 9px; font-size: .9375rem; }
.banner-checkbox input { width: 18px; height: 18px; accent-color: #183858; }
.banner-fields .bk-form-actions { margin: 0; }
.banner-help { margin: 0 0 18px; color: #617386; font-size: .9375rem; }
.banner-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
.banner-card { margin: 0; min-width: 0; }
.banner-card > img { aspect-ratio: 16 / 8; height: auto; }
.banner-card-title { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
.banner-card-title h2 { font-size: 1.0625rem; overflow-wrap: anywhere; }
.banner-status { font-size: .8125rem; padding: 3px 9px; border-radius: 20px; color: #22624d; background: #e9f4ee; }
.banner-status.hidden { color: #626d79; background: #edf0f3; }
.banner-card p { color: #617386; font-size: .875rem; margin: 10px 0 16px; overflow-wrap: anywhere; }
.banner-card-actions { display: flex; flex-wrap: wrap; gap: 7px; }
.banner-card-actions .bk-button { min-height: 40px; }
.banner-up { transform: rotate(-90deg); }
.banner-down { transform: rotate(90deg); }
@media (max-width: 1100px) { .banner-editor { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 700px) { .banner-grid { grid-template-columns: minmax(0, 1fr); } }
</style>
