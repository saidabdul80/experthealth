import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from '@/components/layout/AppLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'ExpertHealth';

void createInertiaApp({
    title: (title) => (title ? `${title} | ${appName}` : appName),
    layout: (name) =>
        ['Login', 'Docs'].includes(name) || name.startsWith('auth/')
            ? null
            : AppLayout,
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#007c65',
    },
});
