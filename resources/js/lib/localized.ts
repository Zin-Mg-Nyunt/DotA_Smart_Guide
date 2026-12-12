import type { Locale } from '@/lib/i18n';

/** A bilingual field as stored in the knowledge data. */
export type LocalizedText = { my?: string | null; en?: string | null };

export type PickedText = {
    text: string;
    /** True when English is shown although another language was asked for. */
    untranslated: boolean;
};

export function pickLocalized(
    field: LocalizedText | null | undefined,
    locale: Locale,
): PickedText {
    const wanted = field?.[locale];

    if (wanted) {
        return { text: wanted, untranslated: false };
    }

    const fallback = field?.en ?? '';

    return { text: fallback, untranslated: locale !== 'en' && fallback !== '' };
}
