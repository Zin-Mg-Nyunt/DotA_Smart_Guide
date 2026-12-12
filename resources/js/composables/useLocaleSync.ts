import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { i18n } from '@/lib/i18n';

/** Keeps vue-i18n and <html lang> in step with the server-resolved locale. */
export function useLocaleSync(): void {
    const page = usePage();

    watch(
        () => page.props.locale,
        (locale) => {
            i18n.global.locale.value = locale;
            document.documentElement.lang = locale;
        },
        { immediate: true },
    );
}
