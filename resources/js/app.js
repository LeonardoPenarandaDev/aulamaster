import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { i18n } from './i18n';
import { setupImpersonation } from './impersonation';

// El nombre de la institución llega en la vista raíz (app.blade.php), así se
// puede cambiar desde la configuración institucional sin recompilar.
const appName =
    document.querySelector('meta[name="application-name"]')?.content ||
    import.meta.env.VITE_APP_NAME ||
    'AulaMaster';

setupImpersonation();

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(i18n)
            .mount(el);
    },
    progress: {
        color: '#4f46e5',
    },
});
