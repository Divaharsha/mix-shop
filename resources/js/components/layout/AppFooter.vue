<script setup>
import AppIcon from '@/components/ui/AppIcon.vue';
import { useSettings } from '@/stores/settings';
import { useLocaleText } from '@/composables/useLocaleText';

const settings = useSettings();
const { tr } = useLocaleText();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="mt-20 bg-ink text-stone-300">
        <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <RouterLink :to="{ name: 'home' }" class="inline-block rounded-2xl bg-white px-4 py-3 shadow-sm">
                    <img src="/images/logo.png" alt="Mathi — SHG product, Tamil Nadu, India" class="h-20 w-auto" />
                </RouterLink>
                <p class="mt-4 max-w-md text-sm leading-relaxed">{{ $t('footer.about') }}</p>
            </div>
            <div>
                <h4 class="mb-4 text-sm font-semibold tracking-wide text-white uppercase">{{ $t('footer.quickLinks') }}</h4>
                <ul class="space-y-2 text-sm">
                    <li v-for="cat in settings.categories.slice(0, 6)" :key="cat.id">
                        <RouterLink :to="{ name: 'shop', query: { category: cat.slug } }" class="hover:text-white">{{ tr(cat.name) }}</RouterLink>
                    </li>
                    <li><RouterLink :to="{ name: 'about' }" class="hover:text-white">{{ $t('nav.about') }}</RouterLink></li>
                </ul>
            </div>
            <div>
                <h4 class="mb-4 text-sm font-semibold tracking-wide text-white uppercase">{{ $t('footer.contact') }}</h4>
                <ul class="space-y-3 text-sm">
                    <li class="flex gap-2"><AppIcon name="map-pin" :size="18" /> {{ settings.store_address }}</li>
                    <li class="flex gap-2"><AppIcon name="phone" :size="18" /> {{ settings.store_phone }}</li>
                    <li class="flex gap-2"><AppIcon name="mail" :size="18" /> {{ settings.store_email }}</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-page flex flex-col items-center justify-between gap-2 py-5 text-xs text-stone-400 sm:flex-row">
                <p>© {{ year }} {{ settings.store_name }}. {{ $t('footer.rights') }}</p>
                <p class="flex items-center gap-1.5"><AppIcon name="cash" :size="14" /> {{ $t('footer.cod') }}</p>
            </div>
        </div>
    </footer>
</template>
