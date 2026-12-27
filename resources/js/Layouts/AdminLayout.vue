<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Icon from '../Components/Icon.vue';
import { useBooks } from '../lib/accounting';
const props = defineProps({ title: String, preview: Boolean });
const { page, t, can, url, rtl } = useBooks();
const menuOpen = ref(false);
const search = ref('');
const narrow = ref(false);
const absolute = path => (page.props.baseUrl || '') + path;
const user = computed(() => page.props.auth?.user || { full_name: 'Preview', role: 'viewer' });
const installed = computed(() => !!page.props.company && !props.preview);
const definitions = [
    { title: 'Workspace', items: [['Overview', 'home', '', 'read'], ['Visa inquiries', 'mail', '/visa-inquiries', 'inquiries'], ['AI travel checklist', 'spark', '/admin/books/travel-checklist', 'inquiries'], ['Aging & reminders', 'bell', '/aging', 'read']] },
    { title: 'Website & settings', items: [['Website editor', 'globe', '/website', 'settings'], ['Homepage banners', 'image', '/banners', 'settings'], ['Visa catalogue', 'visa', '/admin/visa_admin.php', 'costs'], ['Settings', 'spark', '/settings', 'settings']] },
    { title: 'Sales & customers', items: [['Invoices', 'document', '/documents?kind=invoice', 'read'], ['Quotations', 'copy', '/documents?kind=quotation', 'read'], ['Credit notes', 'copy', '/documents?kind=credit_note', 'refunds'], ['Customers', 'people', '/parties?kind=customer', 'read'], ['Payments', 'wallet', '/payments', 'read']] },
    { title: 'Purchasing', items: [['Bills', 'document', '/documents?kind=bill', 'purchase'], ['Purchase returns', 'copy', '/documents?kind=purchase_return', 'purchase'], ['Expenses', 'wallet', '/documents?kind=expense', 'purchase'], ['Suppliers', 'people', '/parties?kind=supplier', 'costs'], ['Items & inventory', 'hotel', '/items', 'read']] },
    { title: 'Finance', items: [['Reports', 'chart', '/reports', 'reports'], ['Journals', 'document', '/journals', 'journals']] },
    { title: 'Travel operations', items: [['Flight tickets', 'plane', '/admin/tickets/list.php', 'costs'], ['Visa applications', 'visa', '/admin/visa_applications/list.php', 'costs'], ['Hotels & stays', 'hotel', '/admin/hotels/list.php', 'costs'], ['Transfers', 'location', '/admin/transfers/list.php', 'costs'], ['Travel groups', 'globe', '/admin/travel_groups/list.php', 'costs']] },
];
const groups = computed(() => {
    const source = installed.value ? definitions : [{ title: 'Workspace', items: [['Overview', 'home', props.preview ? '/studio/accounting' : '/admin/dashboard.php', 'read'], ['Invoices', 'document', props.preview ? '/studio/invoices' : '/admin/invoices/list.php', 'read'], ['Payments', 'wallet', props.preview ? '/studio/payments' : '/admin/payments/list.php', 'read'], ['Expenses', 'wallet', props.preview ? '/studio/expenses' : '/admin/expenses/list.php', 'read']] }];
    const term = search.value.trim().toLocaleLowerCase();
    return source.map(group => ({ title: group.title, items: group.items.filter(item => (!installed.value || can(item[3])) && (!term || (t(item[0]) + ' ' + t(group.title)).toLocaleLowerCase().includes(term))).map(item => ({ label: item[0], icon: item[1], href: item[2].startsWith('/admin/') || item[2].startsWith('/studio/') ? absolute(item[2]) : url(item[2]), legacy: item[2].startsWith('/admin/') })) })).filter(group => group.items.length);
});
const active = href => {
    const target = new URL(href, window.location.origin);
    const current = new URL(page.url, window.location.origin);
    return target.pathname === current.pathname && (!target.search || target.searchParams.get('kind') === current.searchParams.get('kind'));
};
let media;
const resize = event => { narrow.value = event.matches; if (!event.matches) menuOpen.value = false; };
onMounted(() => { media = window.matchMedia('(max-width: 960px)'); narrow.value = media.matches; media.addEventListener('change', resize); });
onBeforeUnmount(() => media?.removeEventListener('change', resize));
</script>

<template>
    <div class="lg-app professional-admin" :dir="rtl ? 'rtl' : 'ltr'" @keydown.esc="menuOpen = false">
        <div v-if="menuOpen" class="lg-sidebar-overlay" @click="menuOpen = false" />
        <aside id="admin-sidebar" class="lg-sidebar" :class="{ open: menuOpen }" :inert="narrow && !menuOpen ? true : undefined">
            <div class="ad-brand-row">
                <a :href="absolute('/')" class="bk-brand"><img v-if="page.props.company?.has_logo" :src="url('/logo')" alt="" /><span v-else class="bk-brand-mark"><Icon name="plane" :size="23" /></span><span><strong>{{ page.props.company?.name || 'London Gate' }}</strong><small>TRAVEL & TOURISM</small></span></a>
                <button type="button" class="lg-icon-button ad-sidebar-close" :aria-label="t('Close navigation')" @click="menuOpen = false"><Icon name="close" :size="18" /></button>
            </div>
            <div class="ad-nav-search"><Icon name="search" :size="16" /><input v-model="search" type="search" :placeholder="t('Find a page')" :aria-label="t('Find a page')" /></div>
            <nav :aria-label="t('Admin navigation')">
                <section v-for="group in groups" :key="group.title" class="ad-nav-group"><h2 class="ad-nav-heading">{{ t(group.title) }}</h2><component :is="item.legacy ? 'a' : Link" v-for="item in group.items" :key="item.href" :href="item.href" class="lg-sidebar-nav" :class="{ active: active(item.href) }" :aria-current="active(item.href) ? 'page' : undefined" @click="menuOpen = false"><Icon :name="item.icon" :size="18" /><span>{{ t(item.label) }}</span><b v-if="item.label==='Visa inquiries' && page.props.visaInquiryCount" class="bk-inquiry-badge">{{ page.props.visaInquiryCount }}</b><Icon v-if="active(item.href)" name="chevron" :size="13" class="ad-active-arrow" /></component></section>
                <p v-if="!groups.length" class="ad-nav-empty">{{ t('No pages found') }}</p>
            </nav>
            <div class="ad-sidebar-site"><a :href="absolute('/')" target="_blank" rel="noopener"><Icon name="globe" :size="17" />{{ t('View website') }}<Icon name="arrow" :size="15" /></a></div>
            <div class="lg-sidebar-bottom"><span class="lg-avatar">{{ user.full_name?.[0] }}</span><span class="ad-user-copy"><strong>{{ user.full_name }}</strong><small>{{ t(page.props.accountingRole || user.role) }}</small></span><button v-if="!preview" type="button" class="lg-icon-button" :aria-label="t('Sign out')" @click="router.post(absolute('/admin/logout.php'))"><Icon name="logout" :size="18" /></button></div>
        </aside>
        <main class="lg-main">
            <header class="lg-admin-header">
                <div class="bk-header-start"><button type="button" class="lg-icon-button lg-mobile-button" :aria-label="t('Open navigation')" aria-controls="admin-sidebar" :aria-expanded="menuOpen" @click="menuOpen = !menuOpen"><Icon name="menu" /></button><div class="lg-breadcrumb"><span>{{ t('Business workspace') }}</span><Icon name="chevron" :size="12" /><strong>{{ t(title) }}</strong></div></div>
                <div class="lg-admin-header-actions">
                    <a :href="absolute('/')" target="_blank" rel="noopener" class="ad-view-site" :aria-label="t('View website')"><Icon name="globe" :size="17" /><span>{{ t('View website') }}</span><Icon name="arrow" :size="13" /></a>
                    <select v-if="installed" :value="page.props.locale" aria-label="Language" @change="router.post(url('/locale'), { locale: $event.target.value }, { preserveScroll: true })"><option value="en">English</option><option value="ckb">کوردی</option><option value="ar">العربية</option></select>
                    <Link v-if="installed" :href="url('/aging')" class="lg-icon-button ad-reminders" :aria-label="t('Aging & reminders')"><Icon name="bell" :size="19" /></Link><span class="lg-avatar ad-header-avatar">{{ user.full_name?.[0] }}</span>
                </div>
            </header>
            <div v-if="preview" class="lg-preview-banner">Sample preview · Changes are not saved.</div>
            <div class="lg-workspace">
                <div v-if="page.props.flash?.success" class="lg-notice success" role="status"><Icon name="check" :size="17" />{{ page.props.flash.success }}</div>
                <div v-if="Object.keys(page.props.errors || {}).length" class="bk-errors" role="alert"><p v-for="(error, key) in page.props.errors" :key="key">{{ error }}</p></div>
                <slot />
                <footer class="ad-workspace-footer"><span>London Gate · {{ t('Business workspace') }}</span><span>{{ t('Thoughtfully organised. Ready for what is next.') }}</span></footer>
            </div>
        </main>
    </div>
</template>
