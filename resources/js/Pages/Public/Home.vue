<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Icon from '../../Components/Icon.vue';
import HeroBanner from '../../Components/HeroBanner.vue';
import { computed } from 'vue';
import { useWebsite } from '../../lib/website';
defineProps({ bannerSlides: { type: Array, required: true } });
const page = usePage(); const url = path => (page.props.baseUrl || '') + path;
const { site } = useWebsite();
const serviceRoutes = [{ icon: 'plane', path: '/customer/book_ticket.php' }, { icon: 'visa', path: '/visas' }, { icon: 'hotel', path: '/customer/hotel_booking.php' }, { icon: 'spark', path: '/contact' }];
const tripServices = computed(() => site.value.trip_services.map((service, i) => ({ ...service, ...serviceRoutes[i] })));
const destinations = computed(() => site.value.destinations);
const services = computed(() => site.value.home_services.map((service, i) => ({ ...service, ...serviceRoutes[i] })));
</script>
<template><Head title="Extraordinary journeys" /><PublicLayout>
    <HeroBanner :slides="bannerSlides" :base-url="page.props.baseUrl || ''">
        <div class="lg-wrap">
            <span class="lg-eyebrow">{{ site.hero.eyebrow }}</span>
            <h1>{{ site.hero.line1 }}<br><em>{{ site.hero.line2 }}</em></h1>
            <p>{{ site.hero.description }}</p>
            <div class="lg-hero-actions">
                <Link :href="url('/customer/book_ticket.php')" class="lg-button gold">{{ site.hero.primary_label }}<Icon name="arrow" :size="16" /></Link>
                <Link :href="url('/services')" class="lg-link">{{ site.hero.secondary_label }}<Icon name="arrow" :size="15" /></Link>
            </div>
        </div>
    </HeroBanner>
    <div class="lg-wrap">
        <nav class="lg-trip-strip" aria-label="Travel services">
            <Link v-for="service in tripServices" :key="service.path" :href="url(service.path)" class="lg-trip-card">
                <Icon :name="service.icon" :size="23" />
                <span class="lg-trip-card-copy"><strong>{{ service.name }}</strong><small>{{ service.action }}</small></span>
                <Icon name="arrow" :size="16" class="lg-trip-card-arrow" />
            </Link>
        </nav>
        <div class="lg-brand-promise"><span v-for="(promise, i) in site.home.promises" :key="i"><Icon :name="['check', 'globe', 'spark'][i]" :size="14" />{{ promise }}</span></div>
    </div>
    <section v-if="site.sections.destinations" class="lg-section"><div class="lg-wrap"><div class="lg-section-heading"><div><span class="lg-eyebrow">{{ site.home.destinations_eyebrow }}</span><h2>{{ site.home.destinations_title }}</h2></div><Link :href="url('/contact')" class="lg-link">{{ site.home.destinations_action }}<Icon name="arrow" :size="15" /></Link></div><div class="lg-destination-grid"><Link v-for="destination in destinations" :key="destination.name" :href="url('/contact?destination='+encodeURIComponent(destination.name))" class="lg-destination"><img :src="url(destination.image)" :alt="destination.name+' cityscape'" loading="lazy" /><div class="lg-destination-copy"><div><small>{{ destination.country }}</small><h3>{{ destination.name }}</h3><p>{{ destination.description }}</p></div><span><Icon name="arrow" :size="18" /></span></div></Link></div></div></section>
    <section v-if="site.sections.services" class="lg-section lg-service-band"><div class="lg-wrap"><div class="lg-section-heading"><div><span class="lg-eyebrow">{{ site.home.services_eyebrow }}</span><h2>{{ site.home.services_title }}</h2></div></div><div class="lg-service-grid"><article v-for="service in services" :key="service.name" class="lg-service-card"><Icon :name="service.icon" :size="28" /><h3>{{ service.name }}</h3><p>{{ service.description }}</p><Link :href="url(service.path)" class="lg-link">{{ service.action }}<Icon name="arrow" :size="13" /></Link></article></div></div></section>
    <section v-if="site.sections.story" class="lg-section"><div class="lg-wrap lg-story-grid"><div class="lg-story-art"><img :src="url(site.home.story.image)" :alt="site.home.story.image_alt" loading="lazy" /><div class="lg-story-note"><strong>LG.</strong><span>{{ site.home.story.note }}<br><small class="lg-muted">{{ site.home.story.note_subtitle }}</small></span></div></div><div class="lg-story-copy"><span class="lg-eyebrow">{{ site.home.story.eyebrow }}</span><h2 class="lg-content-lines">{{ site.home.story.title }}</h2><p>{{ site.home.story.body }}</p><Link :href="url('/about')" class="lg-button">{{ site.home.story.button }}<Icon name="arrow" :size="15" /></Link></div></div></section>
    <div v-if="site.sections.tracking" class="lg-wrap"><section class="lg-track-banner"><div><span class="lg-eyebrow">{{ site.home.tracking.eyebrow }}</span><h2>{{ site.home.tracking.title }}</h2><p>{{ site.home.tracking.body }}</p></div><form :action="url('/customer/track_application.php')" method="get" class="lg-track-form"><input name="ref" maxlength="50" aria-label="Application reference" :placeholder="site.home.tracking.placeholder" required /><button class="lg-button gold">{{ site.home.tracking.button }}<Icon name="arrow" :size="15" /></button></form></section></div>
</PublicLayout></template>

<style scoped>
.lg-hero::after {
    background: linear-gradient(90deg, rgba(12, 32, 47, .96) 0%, rgba(15, 37, 51, .82) 34%, rgba(18, 42, 52, .25) 68%, rgba(18, 42, 52, .03) 100%);
}
.lg-hero p { max-width: 390px; }
.lg-hero .lg-button.gold { color: var(--lg-ink); }
.lg-hero .lg-button.gold:hover { background: #cfad78; border-color: #cfad78; }
.lg-trip-strip {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    align-items: stretch;
    padding: 12px;
}
.lg-trip-strip .lg-trip-card {
    min-width: 0;
    padding: 16px 24px;
    gap: 14px;
    border: 0;
    border-inline-end: 1px solid var(--lg-line);
    border-radius: 5px;
    transition: background .2s;
}
.lg-trip-strip .lg-trip-card:last-child { border: 0; }
.lg-trip-card-copy { flex: 1; min-width: 0; }
.lg-trip-card small { display: block; margin-top: 4px; color: #536a79; }
.lg-trip-card > svg { flex-shrink: 0; }
.lg-trip-card .lg-trip-card-arrow { color: var(--lg-ink); transition: transform .2s; }
.lg-trip-card:hover, .lg-trip-card:focus-visible { background: var(--lg-gold-light); }
.lg-trip-card:focus-visible { outline: 3px solid var(--lg-ink); outline-offset: -3px; }
.lg-trip-card:hover small, .lg-trip-card:focus-visible small { text-decoration: underline; text-underline-offset: 3px; }
.lg-trip-card:hover .lg-trip-card-arrow, .lg-trip-card:focus-visible .lg-trip-card-arrow { transform: translateX(3px); }
@media (max-width: 960px) {
    .lg-trip-strip .lg-trip-card { padding: 14px 16px; gap: 10px; }
}
@media (max-width: 700px) {
    .lg-hero { min-height: 0; }
    .lg-hero .lg-wrap { padding-top: 36px; padding-bottom: 24px; }
    .lg-hero .lg-eyebrow { font-size: .6875rem; letter-spacing: .16em; }
    .lg-hero h1 { font-size: clamp(38px, 10.8vw, 46px); margin: 18px 0; }
    .lg-hero p { max-width: 360px; }
    .lg-hero-actions { flex-direction: column; align-items: flex-start; gap: 16px; margin-top: 24px; }
    .lg-hero .lg-button { padding: 12px 20px; }
    .lg-trip-strip { grid-template-columns: minmax(0, 1fr); margin-top: 0; padding: 6px 12px; }
    .lg-trip-strip .lg-trip-card {
        flex-direction: row;
        text-align: start;
        gap: 14px;
        padding: 16px 12px;
        border-inline-end: 0;
        border-block-end: 1px solid var(--lg-line);
    }
    .lg-trip-card strong { font-size: 1rem; }
    .lg-trip-card > svg { width: 23px; }
    .lg-trip-card .lg-trip-card-arrow { width: 16px; }
}
</style>
