<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Icon from '../../Components/Icon.vue';
import { computed } from 'vue';
import { useWebsite } from '../../lib/website';
const page = usePage(); const url = path => (page.props.baseUrl || '') + path;
const { site } = useWebsite();
const routes = [{ icon: 'plane', path: '/customer/book_ticket.php' }, { icon: 'visa', path: '/visas' }, { icon: 'hotel', path: '/customer/hotel_booking.php' }, { icon: 'location', path: '/contact?destination=Airport+transfer' }, { icon: 'people', path: '/contact?destination=Group+travel' }, { icon: 'spark', path: '/contact' }];
const services = computed(() => site.value.services.cards.map((card, i) => ({ ...card, ...routes[i] })));
</script>
<template><Head title="Our services" /><PublicLayout><section class="lg-page-heading"><div class="lg-wrap"><span class="lg-eyebrow">{{ site.services.eyebrow }}</span><h1 class="lg-content-lines">{{ site.services.title }}</h1><p>{{ site.services.intro }}</p></div></section><section class="lg-section"><div class="lg-wrap"><div class="lg-visa-grid"><article v-for="service in services" :key="service.title" class="lg-visa-card"><Icon :name="service.icon" :size="30" style="color:var(--lg-gold)" /><h3>{{ service.title }}</h3><p style="line-height:1.9;margin-bottom:24px">{{ service.description }}</p><Link :href="url(service.path)" class="lg-link">{{ service.action }}<Icon name="arrow" :size="14" /></Link></article></div></div></section></PublicLayout></template>
