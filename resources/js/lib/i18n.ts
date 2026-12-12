import { createI18n } from 'vue-i18n';
import en from '../../../lang/en.json';
import my from '../../../lang/my.json';

export type Locale = 'my' | 'en';

export const i18n = createI18n({
    legacy: false,
    locale: 'my' as Locale,
    fallbackLocale: 'en',
    messages: { my, en },
});
