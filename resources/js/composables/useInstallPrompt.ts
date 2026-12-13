import { computed, shallowRef } from 'vue';

/** Chrome and Edge only; not part of the DOM types. */
type BeforeInstallPromptEvent = Event & { prompt: () => Promise<unknown> };

const prompt = shallowRef<BeforeInstallPromptEvent | null>(null);

// Fired once, early in the page's life, so the listeners are set on import.
if (typeof window !== 'undefined') {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        prompt.value = event as BeforeInstallPromptEvent;
    });
    window.addEventListener('appinstalled', () => (prompt.value = null));
}

export function useInstallPrompt() {
    const install = async () => {
        const event = prompt.value;
        // The browser allows each event to be used once.
        prompt.value = null;
        await event?.prompt();
    };

    return { canInstall: computed(() => prompt.value !== null), install };
}
