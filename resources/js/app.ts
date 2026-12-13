import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { i18n } from '@/lib/i18n';
import { registerServiceWorker } from '@/lib/pwa';

const appName = import.meta.env.VITE_APP_NAME || 'DotA Smart Guide';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) =>
        name.startsWith('settings/') ? [AppLayout, SettingsLayout] : AppLayout,
    withApp: (app) => {
        app.use(i18n);
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#c9a44c',
    },
});

// This will listen for flash toast data from the server...
initializeFlashToast();

registerServiceWorker();
