import { useI18n } from 'vue-i18n';
import type { Locale } from '@/lib/i18n';
import { pickLocalized } from '@/lib/localized';
import type { LocalizedText, PickedText } from '@/lib/localized';

/** Picks the current language out of a bilingual data field. */
export function useTr() {
    const { locale } = useI18n();

    const tr = (field: LocalizedText | null | undefined): PickedText =>
        pickLocalized(field, locale.value as Locale);

    return { tr };
}
