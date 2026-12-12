import { createI18n } from 'vue-i18n';
import en from './en';
import ta from './ta';

export const SUPPORTED_LOCALES = ['en', 'ta'];
const STORAGE_KEY = 'mathi_locale';

function initialLocale() {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (SUPPORTED_LOCALES.includes(saved)) return saved;
    return navigator.language?.startsWith('ta') ? 'ta' : 'en';
}

const i18n = createI18n({
    legacy: false,
    locale: initialLocale(),
    fallbackLocale: 'en',
    messages: { en, ta },
});

export function setLocale(locale) {
    if (!SUPPORTED_LOCALES.includes(locale)) return;
    i18n.global.locale.value = locale;
    localStorage.setItem(STORAGE_KEY, locale);
    document.documentElement.lang = locale;
}

document.documentElement.lang = i18n.global.locale.value;

export default i18n;
