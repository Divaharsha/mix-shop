<script setup>
import { useI18n } from 'vue-i18n';
import { setLocale, SUPPORTED_LOCALES } from '@/i18n';

defineProps({ dark: { type: Boolean, default: false } });
const { locale, t } = useI18n();
</script>

<template>
    <div class="inline-flex rounded-full p-0.5 text-xs font-semibold" :class="dark ? 'bg-white/10' : 'bg-stone-100'" role="group" :aria-label="t('lang.label')">
        <button
            v-for="code in SUPPORTED_LOCALES"
            :key="code"
            type="button"
            class="rounded-full px-3 py-1 transition"
            :class="locale === code ? 'bg-brand-600 text-white shadow' : dark ? 'text-white/80 hover:text-white' : 'text-stone-600 hover:text-ink'"
            :aria-pressed="locale === code"
            @click="setLocale(code)"
        >
            {{ t(`lang.${code}`) }}
        </button>
    </div>
</template>
