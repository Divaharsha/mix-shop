import { useI18n } from 'vue-i18n';

/**
 * Reads {"en": "...", "ta": "..."} values coming from the API in the active
 * language, falling back to English.
 */
export function useLocaleText() {
    const { locale } = useI18n();

    const tr = (value) => {
        if (value == null) return '';
        if (typeof value === 'string') return value;
        return value[locale.value] || value.en || Object.values(value).find(Boolean) || '';
    };

    return { tr, locale };
}
