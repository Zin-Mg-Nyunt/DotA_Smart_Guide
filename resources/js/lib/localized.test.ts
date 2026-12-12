import { describe, expect, it } from 'vite-plus/test';
import { pickLocalized } from './localized';

describe('pickLocalized', () => {
    const field = { my: 'ဟီးရိုး', en: 'Hero' };

    it('returns the requested language', () => {
        expect(pickLocalized(field, 'my')).toEqual({
            text: 'ဟီးရိုး',
            untranslated: false,
        });
        expect(pickLocalized(field, 'en').text).toBe('Hero');
    });

    it('falls back to English and marks it untranslated', () => {
        expect(pickLocalized({ en: 'Tip', my: '' }, 'my')).toEqual({
            text: 'Tip',
            untranslated: true,
        });
    });

    it('returns empty text for a missing field', () => {
        expect(pickLocalized(null, 'my')).toEqual({
            text: '',
            untranslated: false,
        });
    });
});
