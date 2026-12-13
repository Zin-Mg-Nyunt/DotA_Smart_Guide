/**
 * Registers the service worker of the production build. The Vite dev server
 * needs none.
 */
export function registerServiceWorker(): void {
    if (!import.meta.env.PROD || !('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        // A failed registration only means no offline page or install.
        navigator.serviceWorker.register('/sw.js').catch(() => undefined);
    });
}
