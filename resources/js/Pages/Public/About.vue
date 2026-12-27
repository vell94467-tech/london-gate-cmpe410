<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Icon from '../../Components/Icon.vue';
import { useWebsite } from '../../lib/website';
const page = usePage(); const url = path => (page.props.baseUrl || '') + path;
const { site } = useWebsite();
</script>
<template>
    <Head title="Our story" /><PublicLayout>
        <section class="lg-page-heading"><div class="lg-wrap"><span class="lg-eyebrow">{{ site.about.eyebrow }}</span><h1 class="lg-content-lines">{{ site.about.title }}</h1><p>{{ site.about.intro }}</p></div></section>
        <section class="lg-section"><div class="lg-wrap lg-story-grid">
            <div class="lg-story-copy"><span class="lg-eyebrow">{{ site.about.story_eyebrow }}</span><h2 class="lg-content-lines">{{ site.about.story_title }}</h2><p>{{ site.about.body }}</p><p style="margin-top:18px">{{ site.about.body_secondary }}</p><Link :href="url('/contact')" class="lg-button dark">{{ site.about.button }}<Icon name="arrow" :size="15" /></Link></div>
            <div class="lg-story-art"><img :src="url(site.about.image)" :alt="site.about.image_alt" /><div class="lg-story-note"><strong>01</strong><span class="lg-content-lines">{{ site.about.note }}</span></div></div>
        </div></section>
        <section class="lg-section lg-service-band"><div class="lg-wrap lg-service-grid"><div v-for="(item, i) in site.about.values" :key="i" class="lg-service-card"><Icon :name="['people', 'document', 'globe', 'mail'][i]" :size="27" /><h3>{{ item.title }}</h3><p>{{ item.text }}</p></div></div></section>
    </PublicLayout>
</template>
