import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import '../css/atelier.css';
import '../css/accounting.css';
import '../css/admin-theme.css';
const pages = import.meta.glob('./Pages/**/*.vue');
createInertiaApp({
    title: title => `${title || 'Travel'} - London Gate-KRD`,
    resolve: name => pages[`./Pages/${name}.vue`](),
    setup({ el, App, props, plugin }) { createApp({ render: () => h(App, props) }).use(plugin).mount(el); },
    progress: { color: '#1A3A52' },
});
