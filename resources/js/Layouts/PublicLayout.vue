<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Brand from '../Components/Brand.vue';
import Icon from '../Components/Icon.vue';
import { useWebsite } from '../lib/website';
const page = usePage(); const menuOpen = ref(false);
const url = path => (page.props.baseUrl || '') + path;
const { site, whatsapp } = useWebsite();
const links = computed(() => [[site.value.navigation.home,'/'],[site.value.navigation.services,'/services'],[site.value.navigation.visas,'/visas'],[site.value.navigation.about,'/about'],[site.value.navigation.contact,'/contact']]);
const staffLink = computed(() => page.props.auth?.user
    ? { path: '/admin/dashboard.php', label: 'My workspace' }
    : { path: '/admin/login.php', label: 'Staff login' });
</script>
<template>
<div class="lg-public">
    <div class="lg-topline"><div class="lg-wrap"><span>{{ site.header.strapline }}</span><span>{{ site.header.message }} <a :href="whatsapp" target="_blank" rel="noopener">{{ site.contact.phone }} ↗</a></span></div></div>
    <header class="lg-public-header" @keydown.esc="menuOpen = false"><div class="lg-wrap">
        <Link :href="url('/')" :aria-label="site.brand.name + ' home'"><Brand :brand="site.brand" /></Link>
        <nav id="lg-main-navigation" class="lg-public-nav" :class="{open:menuOpen}" aria-label="Main navigation">
            <Link v-for="link in links" :key="link[1]" :href="url(link[1])" :class="{active:page.url.split('?')[0] === url(link[1])}" :aria-current="page.url.split('?')[0] === url(link[1]) ? 'page' : undefined" @click="menuOpen = false">{{ link[0] }}</Link>
            <Link :href="url(staffLink.path)" class="lg-mobile-login" @click="menuOpen = false">{{ staffLink.label }}</Link>
        </nav>
        <div class="lg-public-header-actions"><Link :href="url(staffLink.path)" class="lg-link lg-header-login">{{ staffLink.label }}</Link><Link :href="url('/customer/book_ticket.php')" class="lg-button dark">{{ site.hero.primary_label }}<Icon name="arrow" :size="15" /></Link><button type="button" class="lg-icon-button lg-mobile-button" aria-label="Toggle navigation" aria-controls="lg-main-navigation" :aria-expanded="menuOpen" @click="menuOpen=!menuOpen"><Icon :name="menuOpen?'close':'menu'" /></button></div>
    </div></header>
    <slot />
    <footer class="lg-public-footer"><div class="lg-wrap">
        <div class="lg-footer-grid"><div><Link :href="url('/')"><Brand :brand="site.brand" /></Link><p class="lg-content-lines">{{ site.footer.description }}</p><a :href="whatsapp" target="_blank" rel="noopener">{{ site.footer.whatsapp_label }} ↗</a></div>
            <div><h3>Explore</h3><Link :href="url('/about')">Our story</Link><Link :href="url('/services')">Our services</Link><Link :href="url('/visas')">Visa guide</Link><Link :href="url('/customer/track_application.php')">Track an application</Link><Link :href="url(staffLink.path)">{{ staffLink.label }}</Link></div>
            <div><h3>Your journey</h3><Link :href="url('/customer/book_ticket.php')">Flight bookings</Link><Link :href="url('/customer/hotel_booking.php')">Hotels & stays</Link><Link :href="url('/customer/visa_services.php')">Visa applications</Link><Link :href="url('/contact')">Group travel</Link></div>
            <div><h3>Let's talk travel</h3><a :href="'tel:' + site.contact.phone_link">{{ site.contact.phone }}</a><a :href="'mailto:' + site.contact.email">{{ site.contact.email }}</a><p class="lg-content-lines">{{ site.contact.address }}</p><Link :href="url('/contact')">{{ site.footer.contact_label }} →</Link></div>
        </div><div class="lg-footer-bottom"><span>© {{ new Date().getFullYear() }} {{ site.footer.copyright }}. All rights reserved.</span><span>{{ site.footer.message }}</span></div>
    </div></footer>
</div>
</template>

<style scoped>
.lg-public-header { position: relative; z-index: 3; }
.lg-public-header-actions > .lg-header-login { display: inline-flex; color: var(--lg-ink); white-space: nowrap; font-size: .9375rem; }
.lg-header-login:hover, .lg-header-login:focus-visible { text-decoration: underline; text-underline-offset: 5px; }
.lg-public-nav .lg-mobile-login { display: none; }
.lg-footer-bottom { gap: 12px; }
@media (max-width: 1100px) {
    .lg-public-nav { display: none; }
    .lg-public-nav.open { display: flex; position: absolute; top: 100%; left: 20px; right: 20px; background: #fcfbf8; border: 1px solid var(--lg-line); padding: 25px; flex-direction: column; z-index: 20; align-items: flex-start; }
    .lg-public-header .lg-mobile-button { display: inline-flex; }
}
@media (max-width: 700px) {
    .lg-public-header { padding: 16px 0; }
    .lg-public-header .lg-wrap { padding-inline: 16px; gap: 8px; }
    .lg-public-header :deep(.lg-brand) { gap: 8px; }
    .lg-public-header :deep(.lg-brand-mark) { width: 28px; height: 32px; }
    .lg-public-header :deep(.lg-brand-logo) { width: 28px; height: 32px; }
    .lg-public-header :deep(.lg-brand-wordmark) { width: 148px; }
    .lg-public-header :deep(.lg-brand-tagline) { display: none; }
    .lg-public-header :deep(.lg-brand-image) { gap: 0; }
    .lg-public-header :deep(.lg-brand strong) { font-size: .8125rem; letter-spacing: .05em; }
    .lg-public-header :deep(.lg-brand small) { display: none; }
    .lg-public-header-actions { gap: 8px; }
    .lg-public-header-actions > .lg-header-login { display: none; }
    .lg-public-nav .lg-mobile-login { display: block; width: 100%; border-top: 1px solid var(--lg-line); padding-top: 16px; margin-top: 4px; }
    .lg-public-header-actions > .lg-button { display: inline-flex; padding: 10px 12px; gap: 7px; font-size: .8125rem; min-height: 40px; }
    .lg-footer-bottom { display: flex; flex-direction: column; align-items: flex-start; gap: 6px; }
}
</style>
