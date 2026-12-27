<script setup>
import { onMounted, onBeforeUnmount, ref, watch, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import { Head } from '@inertiajs/vue3';
const props = defineProps({ document: String });
const root = ref(); const page = usePage(); const headNodes = [];
const admin = computed(() => /\/(admin|whatsapp)\//.test(page.url));
const title = computed(() => new DOMParser().parseFromString(props.document, 'text/html').title.replace(/\s*-\s*London Gate-KRD$/, ''));
const actions = ref('');
let active = true; const originalFetch = window.fetch;
onMounted(async () => {
    // Global scripts in preserved templates need a fresh document on subsequent visits.
    if (window.__legacyPageMounted) { window.location.reload(); return; }
    window.__legacyPageMounted = true;
    const parsed = new DOMParser().parseFromString(props.document, 'text/html');
    document.title = parsed.title || 'London Gate-KRD'; document.body.className = '';
    for (const old of parsed.head.querySelectorAll('style, link[rel="stylesheet"]')) {
        const node = old.cloneNode(true); document.head.append(node); headNodes.push(node);
    }
    const scripts = [...parsed.querySelectorAll('script')];
    parsed.querySelectorAll('script').forEach(node => node.remove());
    if (admin.value) {
        actions.value = parsed.querySelector('.top-bar-right')?.innerHTML || '';
        parsed.querySelectorAll('.sidebar, .top-bar, .navbar, .footer').forEach(node => node.remove());
    } else parsed.querySelectorAll('.navbar, .footer, .sidebar').forEach(node => node.remove());
    root.value.innerHTML = parsed.body.innerHTML;
    root.value.querySelectorAll('form').forEach(form => {
        if (form.method.toLowerCase() === 'get') return;
        let token = form.querySelector('input[name="_token"]');
        if (!token) { token = document.createElement('input'); token.type = 'hidden'; token.name = '_token'; form.append(token); }
        token.value = page.props.csrfToken;
    });
    window.fetch = (input, options = {}) => {
        const url = new URL(input instanceof Request ? input.url : input, location.href);
        if (url.origin === location.origin) {
            const headers = new Headers(options.headers ?? (input instanceof Request ? input.headers : undefined));
            headers.set('X-CSRF-TOKEN', page.props.csrfToken); options = { ...options, headers };
        }
        return originalFetch(input, options);
    };
    for (const old of scripts) {
        if (!active) return;
        const node = document.createElement('script');
        for (const attr of old.attributes) node.setAttribute(attr.name, attr.value);
        node.textContent = old.textContent;
        if (old.src) await new Promise(resolve => { node.onload = resolve; node.onerror = resolve; root.value.append(node); });
        else root.value.append(node);
    }
    if (active) document.dispatchEvent(new Event('DOMContentLoaded'));
});
watch(() => props.document, () => window.location.reload());
onBeforeUnmount(() => { active = false; headNodes.forEach(node => node.remove()); window.fetch = originalFetch; document.body.className = ''; });
</script>
<!-- HTML originates from existing server templates, never arbitrary client input. -->
<template>
    <Head :title="title" />
    <AdminLayout v-if="admin" :title="title"><div class="lg-page-title"><div><span class="lg-eyebrow">Your travel workspace</span><h1>{{ title }}</h1></div><div class="lg-page-title-actions" v-html="actions"></div></div><div v-if="Object.keys(page.props.errors || {}).length" class="lg-notice" role="alert"><span>{{ Object.values(page.props.errors).join(' ') }}</span></div><div ref="root" class="legacy-content"></div></AdminLayout>
    <PublicLayout v-else><div ref="root" class="legacy-public-content"></div></PublicLayout>
</template>
