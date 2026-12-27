import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useWebsite() {
    const page = usePage();
    const site = computed(() => page.props.website);
    const url = path => (page.props.baseUrl || '') + path;
    const whatsapp = computed(() => 'https://wa.me/' + site.value.contact.whatsapp);
    return { site, url, whatsapp };
}
