import { router } from '@inertiajs/vue3';
import type { Locale } from '@/lib/i18n';
import { store } from '@/routes/preferences';

export function usePreferences() {
    const save = (preference: { locale?: Locale; game_version?: string }) => {
        router.post(store.url(), preference, { preserveScroll: true });
    };

    return {
        setLocale: (locale: Locale) => save({ locale }),
        setGameVersion: (version: string) => save({ game_version: version }),
    };
}
