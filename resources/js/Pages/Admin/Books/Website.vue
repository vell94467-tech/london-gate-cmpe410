<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import Icon from '../../../Components/Icon.vue';
import WebsiteField from '../../../Components/WebsiteField.vue';
import { useBooks } from '../../../lib/accounting';

const props = defineProps({ content: Object, images: Array, bannerSlides: Array });
const { t, url, page } = useBooks();
const absolute = path => (page.props.baseUrl || '') + path;
const clone = value => JSON.parse(JSON.stringify(value));
const form = useForm({ content: clone(props.content), uploads: {} });
const tab = ref('Homepage');
const tabs = ['Homepage', 'Brand & contact', 'Destinations', 'Services', 'About us', 'Footer'];
const previews = ref({});
const imageRevision = ref(0);
const get = path => path.split('.').reduce((value, key) => value?.[key], form.content);
const set = (path, value) => { const keys = path.split('.'); const key = keys.pop(); keys.reduce((object, key) => object[key], form.content)[key] = value; };
const field = (label, path, type = 'text', max = null) => ({ label: t(label), path, type, max: max ?? (type === 'textarea' ? 5000 : 600) });
const section = (title, fields, image = null) => ({ title: t(title), fields, image });
const panels = computed(() => {
    if (tab.value === 'Homepage') return [
        section('Hero banner', [field('Eyebrow', 'hero.eyebrow'), field('Headline — first line', 'hero.line1', 'text', 80), field('Headline — second line', 'hero.line2', 'text', 80), field('Description', 'hero.description', 'textarea', 500), field('Primary button', 'hero.primary_label', 'text', 60), field('Secondary link', 'hero.secondary_label', 'text', 80)]),
        section('Destination section', [field('Eyebrow', 'home.destinations_eyebrow'), field('Title', 'home.destinations_title'), field('Button label', 'home.destinations_action')]),
        section('Service section', [field('Eyebrow', 'home.services_eyebrow'), field('Title', 'home.services_title'), ...form.content.home.promises.map((_, i) => field(t('Travel promise') + ' ' + (i + 1), `home.promises.${i}`))]),
        section('Our story', [field('Eyebrow', 'home.story.eyebrow'), field('Title', 'home.story.title', 'textarea'), field('Description', 'home.story.body', 'textarea'), field('Button label', 'home.story.button'), field('Photo note', 'home.story.note'), field('Photo subtitle', 'home.story.note_subtitle'), field('Image description', 'home.story.image_alt')], { key: 'home_story', path: 'home.story.image' }),
        section('Application tracking', [field('Eyebrow', 'home.tracking.eyebrow'), field('Title', 'home.tracking.title'), field('Description', 'home.tracking.body', 'textarea'), field('Button label', 'home.tracking.button'), field('Reference placeholder', 'home.tracking.placeholder')]),
    ];
    if (tab.value === 'Brand & contact') return [
        section('Branding', [field('Brand name', 'brand.name', 'text', 80), field('Tagline', 'brand.tagline', 'text', 120), field('Header strapline', 'header.strapline'), field('Header message', 'header.message')], { key: 'logo', path: 'brand.logo' }),
        section('Contact details', [field('Phone', 'contact.phone'), field('International phone number', 'contact.phone_link'), field('Email', 'contact.email', 'email', 150), field('WhatsApp number', 'contact.whatsapp'), field('Address', 'contact.address', 'textarea')]),
        section('Navigation labels', Object.keys(form.content.navigation).map(key => field(key[0].toUpperCase() + key.slice(1), 'navigation.' + key, 'text', 40))),
    ];
    if (tab.value === 'Destinations') return form.content.destinations.map((destination, i) => section(t('Destination') + ' ' + (i + 1), [field('Name', `destinations.${i}.name`), field('Country', `destinations.${i}.country`), field('Description', `destinations.${i}.description`, 'textarea')], { key: 'destination_' + i, path: `destinations.${i}.image` }));
    if (tab.value === 'Services') return [
        ...form.content.trip_services.map((service, i) => section(t('Quick service card') + ' ' + (i + 1), [field('Name', `trip_services.${i}.name`), field('Action label', `trip_services.${i}.action`)])),
        ...form.content.home_services.map((service, i) => section(t('Homepage service') + ' ' + (i + 1), [field('Title', `home_services.${i}.name`), field('Description', `home_services.${i}.description`, 'textarea'), field('Action label', `home_services.${i}.action`)])),
        section('Services page', [field('Eyebrow', 'services.eyebrow'), field('Title', 'services.title', 'textarea'), field('Introduction', 'services.intro', 'textarea')]),
        ...form.content.services.cards.map((service, i) => section(t('Service') + ' ' + (i + 1), [field('Title', `services.cards.${i}.title`), field('Description', `services.cards.${i}.description`, 'textarea'), field('Action label', `services.cards.${i}.action`)])),
    ];
    if (tab.value === 'About us') return [
        section('About us', [field('Eyebrow', 'about.eyebrow'), field('Title', 'about.title', 'textarea'), field('Introduction', 'about.intro', 'textarea'), field('Story eyebrow', 'about.story_eyebrow'), field('Story title', 'about.story_title', 'textarea'), field('Description', 'about.body', 'textarea'), field('Second paragraph', 'about.body_secondary', 'textarea'), field('Button label', 'about.button'), field('Photo note', 'about.note', 'textarea'), field('Image description', 'about.image_alt')], { key: 'about_story', path: 'about.image' }),
        ...form.content.about.values.map((value, i) => section(t('Our values') + ' ' + (i + 1), [field('Title', `about.values.${i}.title`), field('Description', `about.values.${i}.text`, 'textarea')])),
    ];
    return [section('Footer', [field('Description', 'footer.description', 'textarea'), field('WhatsApp link label', 'footer.whatsapp_label'), field('Contact link label', 'footer.contact_label'), field('Footer message', 'footer.message'), field('Copyright name', 'footer.copyright')])];
});
const clearPreviews = () => { Object.values(previews.value).forEach(URL.revokeObjectURL); previews.value = {}; };
const upload = (key, file) => { if (previews.value[key]) URL.revokeObjectURL(previews.value[key]); form.uploads[key] = file; previews.value[key] = file ? URL.createObjectURL(file) : ''; };
const choose = (image, value) => { set(image.path, value); upload(image.key, null); imageRevision.value++; };
const previewImage = image => previews.value[image.key] || (get(image.path) ? absolute(get(image.path)) : '');
const save = () => form.post(url('/website'), { forceFormData: true, preserveScroll: true, onSuccess: () => {
    form.content = clone(props.content); form.uploads = {}; form.defaults({ content: clone(props.content), uploads: {} }); clearPreviews(); imageRevision.value++;
} });
const discard = () => { form.reset(); form.clearErrors(); clearPreviews(); imageRevision.value++; };
onBeforeUnmount(clearPreviews);
</script>

<template>
    <Head :title="t('Website editor')" /><AdminLayout title="Website editor">
        <form @submit.prevent="save">
            <div class="bk-title">
                <div><span class="ad-eyebrow">{{ t('Your customer experience') }}</span><h1>{{ t('Website editor') }}</h1><p>{{ t('Make your website feel like your business.') }}</p></div>
                <div class="bk-title-actions"><span class="wc-save-status" :class="{ dirty: form.isDirty }">{{ t(form.isDirty ? 'Unsaved changes' : 'All changes saved') }}</span><button type="button" class="bk-button" :disabled="!form.isDirty || form.processing" @click="discard">{{ t('Discard changes') }}</button><button type="submit" class="bk-button primary" :disabled="form.processing"><Icon name="check" :size="16" />{{ t(form.processing ? 'Saving…' : 'Save website') }}</button></div>
            </div>
            <div class="wc-context"><div><Icon name="globe" :size="20" /><span>{{ t('Manage homepage copy, photos, services and contact details in one place.') }}</span></div><Link :href="url('/banners')">{{ t('Manage banner photos') }}<Icon name="arrow" :size="15" /></Link></div>
            <div class="bk-tabs wc-tabs" role="tablist" :aria-label="t('Website sections')"><button v-for="item in tabs" :key="item" type="button" role="tab" :aria-selected="tab === item" :class="{ active: tab === item }" @click="tab = item">{{ t(item) }}</button></div>
            <div class="wc-grid">
                <div class="wc-fields" role="tabpanel" :aria-label="t(tab)">
                    <section v-if="tab === 'Homepage'" class="bk-panel"><div class="bk-panel-head"><h2>{{ t('Homepage sections') }}</h2><small>{{ t('Choose what customers see') }}</small></div><div class="bk-panel-body wc-toggles"><label v-for="(_, key) in form.content.sections" :key="key"><input v-model="form.content.sections[key]" type="checkbox" /><span>{{ t({ destinations: 'Destinations', services: 'Services', story: 'Our story', tracking: 'Application tracking' }[key]) }}</span></label></div></section>
                    <section v-for="panel in panels" :key="panel.title" class="bk-panel">
                        <div class="bk-panel-head"><h2>{{ panel.title }}</h2></div>
                        <div class="bk-panel-body">
                            <div class="bk-fields"><WebsiteField v-for="item in panel.fields" :key="item.path" :field="item" :model-value="get(item.path)" :error="form.errors['content.' + item.path]" @update:model-value="set(item.path, $event)" /></div>
                            <div v-if="panel.image" class="wc-image-editor">
                                <div class="wc-image-preview" :class="{ logo: panel.image.key === 'logo' }"><img v-if="previewImage(panel.image)" :src="previewImage(panel.image)" alt="" /><Icon v-else name="image" :size="32" /></div>
                                <div><label class="bk-field"><span>{{ t('Choose photo') }}</span><select :id="'wc-image-' + panel.image.key" :value="get(panel.image.path)" @change="choose(panel.image, $event.target.value)"><option v-if="panel.image.key === 'logo'" value="">{{ t('Use the London Gate symbol') }}</option><option v-for="image in images" :key="image.url" :value="image.url">{{ image.name }}</option></select></label><label class="bk-field wc-upload"><span>{{ t('Or upload a new image') }}</span><input :key="panel.image.key + imageRevision" :id="'wc-upload-' + panel.image.key" type="file" accept="image/jpeg,image/png,image/webp" @change="upload(panel.image.key, $event.target.files[0] || null)" /><small>{{ t('JPG, PNG or WebP, up to 2 MB.') }}</small><small v-if="form.errors['uploads.' + panel.image.key]" class="lg-error">{{ form.errors['uploads.' + panel.image.key] }}</small></label></div>
                            </div>
                        </div>
                    </section>
                </div>
                <aside class="wc-preview-column">
                    <div class="wc-preview-label"><span><i />{{ t('Live preview') }}</span><a :href="absolute('/')" target="_blank" rel="noopener">{{ t('Open website') }}<Icon name="arrow" :size="14" /></a></div>
                    <div class="wc-mini-site" aria-label="Homepage preview"><div class="wc-mini-header"><strong>{{ form.content.brand.name }}</strong><small>{{ form.content.navigation.home }} · {{ form.content.navigation.services }}</small></div><div class="wc-mini-hero" :style="{ backgroundImage: `linear-gradient(90deg,#102d40ed,#102d4033),url('${absolute(bannerSlides[0].image)}')` }"><small>{{ form.content.hero.eyebrow }}</small><h2>{{ form.content.hero.line1 }}<em>{{ form.content.hero.line2 }}</em></h2><p>{{ form.content.hero.description }}</p><span>{{ form.content.hero.primary_label }} →</span></div><div class="wc-mini-services"><span v-for="service in form.content.trip_services" :key="service.name">{{ service.name }}</span></div><div v-if="form.content.sections.destinations" class="wc-mini-destinations"><h3>{{ form.content.home.destinations_title }}</h3><div><article v-for="(destination, index) in form.content.destinations" :key="index"><img :src="previewImage({ key: 'destination_' + index, path: `destinations.${index}.image` })" alt="" /><strong>{{ destination.name }}</strong></article></div></div><div class="wc-mini-footer"><strong>{{ form.content.brand.name }}</strong><span>{{ form.content.contact.phone }}</span><span>{{ form.content.contact.email }}</span></div></div>
                    <div class="wc-publish-note"><Icon name="check" :size="18" /><div><strong>{{ t('Ready when you are') }}</strong><p>{{ t('Save your changes to update the public website. Customers see the new content on their next visit.') }}</p></div></div>
                    <Link :href="url('/banners')" class="wc-tool-link"><Icon name="image" :size="20" /><span><strong>{{ t('Homepage banners') }}</strong><small>{{ t('Upload and reorder slideshow photos') }}</small></span><Icon name="chevron" :size="16" /></Link>
                </aside>
            </div>
        </form>
    </AdminLayout>
</template>

<style scoped>
.wc-save-status { font-size: 11px; color: #778c80; display: inline-flex; align-items: center; gap: 6px; }
.wc-save-status::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: #88a18c; }
.wc-save-status.dirty { color: #a88a50; }.wc-save-status.dirty::before { background: #c0a269; }
.wc-context { display: flex; justify-content: space-between; align-items: center; gap: 18px; padding: 18px 21px; background: #ece6db; border: 1px solid #dfd7c7; border-radius: 12px; margin-bottom: 23px; font-size: 12px; color: #7e705a; }
.wc-context > div { display: flex; align-items: center; gap: 12px; }.wc-context svg { flex-shrink: 0; }
.wc-context > a { display: flex; align-items: center; gap: 8px; color: #375163; white-space: nowrap; font-weight: 650; }
.wc-grid { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(300px, 1fr); gap: 27px; align-items: start; }
.wc-fields { min-width: 0; }.wc-preview-column { position: sticky; top: 103px; min-width: 0; }
.wc-preview-label { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 13px; font-size: 10px; color: #7e8e95; }
.wc-preview-label span, .wc-preview-label a { display: inline-flex; gap: 6px; align-items: center; }.wc-preview-label i { width: 5px; height: 5px; border-radius: 50%; background: #8da28f; }
.wc-mini-site { border: 1px solid #dfddd3; border-radius: 13px; background: #fcfbf8; overflow: hidden; box-shadow: 0 10px 30px #142f4008; }
.wc-mini-header { display: flex; align-items: center; justify-content: space-between; gap: 13px; padding: 18px; font-size: 9px; color: #27475d; }.wc-mini-header strong { max-width: 55%; overflow-wrap: anywhere; }.wc-mini-header small { font-size: 7px; color: #7d898d; }
.wc-mini-hero { padding: 27px 23px 29px; background-size: cover; background-position: center; color: white; }.wc-mini-hero > small { font-size: 6px; text-transform: uppercase; letter-spacing: .17em; color: #dac29e; }.wc-mini-hero h2 { font-size: 24px; color: white; margin: 13px 0; line-height: 1.15; letter-spacing: -.06em; overflow-wrap: anywhere; }.wc-mini-hero h2 em { display: block; color: #e0bf8e; font: italic 26px/1.2 Georgia,serif; }.wc-mini-hero p { font-size: 8px; color: #d3dde0; max-width: 220px; line-height: 1.8; }.wc-mini-hero > span { display: inline-block; padding: 9px 13px; margin-top: 16px; font-size: 8px; border-radius: 4px; background: #bc9962; color: #122d40; font-weight: 700; }
.wc-mini-services { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); padding: 14px; gap: 8px; border-bottom: 1px solid #e8e3d9; font-size: 7px; text-align: center; font-weight: 650; }
.wc-mini-destinations { padding: 23px 17px; }.wc-mini-destinations h3 { font-size: 13px; margin-bottom: 13px; color: #335060; }.wc-mini-destinations > div { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 8px; }.wc-mini-destinations article { min-width: 0; }.wc-mini-destinations img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 5px; }.wc-mini-destinations strong { display: block; font-size: 8px; margin-top: 5px; overflow-wrap: anywhere; }
.wc-mini-footer { padding: 18px; background: #eeeae2; display: flex; flex-direction: column; gap: 3px; font-size: 8px; color: #7b8587; }.wc-mini-footer strong { color: #365265; font-size: 9px; margin-bottom: 5px; }
.wc-publish-note { display: flex; gap: 11px; margin: 20px 3px; color: #89969b; }.wc-publish-note > svg { flex-shrink: 0; color: #ad956b; margin-top: 2px; }.wc-publish-note strong { font-size: 11px; color: #536b7b; }.wc-publish-note p { font-size: 10px; margin-top: 4px; line-height: 1.9; }
.wc-tool-link { display: flex; align-items: center; gap: 12px; padding: 18px; border: 1px solid #dfddd5; border-radius: 11px; background: #fffefa; color: #aa8d5d; }.wc-tool-link span { flex: 1; }.wc-tool-link strong { display: block; font-size: 12px; color: #365165; }.wc-tool-link small { display: block; margin-top: 3px; font-size: 10px; color: #87969c; }
.wc-image-editor { display: grid; grid-template-columns: 140px minmax(0,1fr); gap: 20px; padding-top: 23px; margin-top: 23px; border-top: 1px solid #ede9e0; }.wc-image-preview { border-radius: 9px; background: #f0ece3; overflow: hidden; aspect-ratio: 1.1; display: grid; place-items: center; color: #ad9874; }.wc-image-preview img { width: 100%; height: 100%; object-fit: cover; }.wc-image-preview.logo img { object-fit: contain; padding: 16px; }.wc-upload { margin-top: 13px; }.wc-upload input { max-width: 100%; font-size: 10px !important; }
.wc-toggles { display: flex; flex-wrap: wrap; gap: 15px 25px; }.wc-toggles label { display: inline-flex; align-items: center; gap: 8px; font-size: 12px; color: #59717e; }.wc-toggles input { width: 17px; height: 17px; }
@media (max-width: 1250px) { .wc-grid { grid-template-columns: minmax(0,1fr); }.wc-preview-column { position: static; max-width: 500px; width: 100%; }.wc-context { flex-wrap: wrap; } }
@media (max-width: 600px) { .wc-image-editor { grid-template-columns: minmax(0,1fr); }.wc-image-preview { max-width: 230px; aspect-ratio: 16/9; }.wc-context { padding: 17px; }.wc-save-status { width: 100%; } }
</style>
