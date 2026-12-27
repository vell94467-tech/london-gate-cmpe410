<script setup>
import { usePage } from '@inertiajs/vue3';
defineProps({ brand: { type: Object, default: () => ({ name: 'LONDON GATE', tagline: 'TRAVEL & TOURISM · KRD', logo: '' }) } });
const page = usePage();
const url = path => (page.props.baseUrl || '') + path;
</script>
<template>
    <span class="lg-brand" :class="{ 'lg-brand-image': !brand.logo }">
        <template v-if="brand.logo">
            <img class="lg-brand-logo" :src="url(brand.logo)" alt="" />
            <span><strong>{{ brand.name }}</strong><small>{{ brand.tagline }}</small></span>
        </template>
        <template v-else>
            <img class="lg-brand-wordmark" :src="url('/assets/images/london-gate-logo-transparent.png')" :alt="brand.name" />
            <small class="lg-brand-tagline">{{ brand.tagline }}</small>
        </template>
    </span>
</template>
<style scoped>
.lg-brand-logo { width: 35px; height: 39px; object-fit: contain; flex-shrink: 0; }
.lg-brand-image { flex-direction: column; align-items: flex-start; gap: 3px; }
.lg-brand-wordmark { display: block; width: 190px; height: auto; object-fit: contain; flex-shrink: 0; }
.lg-brand-tagline { margin: 0 0 0 3px; font-size: .625rem; letter-spacing: .22em; line-height: 1.2; }
</style>
