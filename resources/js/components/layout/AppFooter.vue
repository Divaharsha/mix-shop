<script setup>
import AppIcon from '@/components/ui/AppIcon.vue';
import { POLICY_PAGES } from '@/content/policies';
import { useSettings } from '@/stores/settings';
import { useLocaleText } from '@/composables/useLocaleText';
import { useContacts } from '@/composables/useContacts';
import BrandIcon from '@/components/ui/BrandIcon.vue';

const settings = useSettings();
const { tr } = useLocaleText();
const { phones, whatsapp, socials } = useContacts();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="mt-20 w-full bg-ink text-stone-300">
        <!-- values strip -->
        <div class="border-b border-white/10 bg-leaf-900/40">
            <ul class="container-page grid grid-cols-2 gap-4 py-6 text-sm md:grid-cols-4">
                <li v-for="(v, i) in $tm('footer.values')" :key="i" class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white/10 text-turmeric-400"><AppIcon :name="['leaf', 'flame', 'users', 'wheat'][i]" :size="20" /></span>
                    <span><span class="block font-semibold text-white">{{ $rt(v.title) }}</span><span class="block text-xs text-stone-400">{{ $rt(v.text) }}</span></span>
                </li>
            </ul>
        </div>
        <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.6fr_1fr_1fr_1.2fr]">
            <div>
                <RouterLink :to="{ name: 'home' }" class="inline-block rounded-2xl bg-white px-4 py-3 shadow-sm">
                    <img src="/images/logo.png" alt="Mathi — SHG product, Tamil Nadu, India" class="h-20 w-auto" />
                </RouterLink>
                <p class="mt-4 max-w-md text-sm leading-relaxed">{{ $t('footer.about') }}</p>
                <p class="font-tamil mt-4 text-sm font-semibold text-turmeric-400" lang="ta">உழவே துணை – உணவே மருந்து</p>
                <p class="text-xs text-stone-400">{{ $t('footer.motto') }}</p>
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
                <h4 class="mb-4 text-sm font-semibold tracking-wide text-white uppercase">{{ $t('footer.help') }}</h4>
                <ul class="space-y-2 text-sm">
                    <li><RouterLink :to="{ name: 'contact' }" class="hover:text-white">{{ $t('policy.titles.contact') }}</RouterLink></li>
                    <li v-for="p in POLICY_PAGES" :key="p">
                        <RouterLink :to="{ name: 'policy', params: { page: p } }" class="hover:text-white">{{ $t(`policy.titles.${p}`) }}</RouterLink>
                    </li>
                </ul>
            </div>
            <div>
                <h4 class="mb-4 text-sm font-semibold tracking-wide text-white uppercase">{{ $t('footer.contact') }}</h4>
                <ul class="space-y-3 text-sm">
                    <li class="flex gap-2"><AppIcon name="map-pin" :size="18" class="shrink-0" /> {{ settings.store_address }}</li>
                    <li v-for="p in phones" :key="p.href"><a :href="p.href" class="flex gap-2 hover:text-white"><AppIcon name="phone" :size="18" class="shrink-0" /> {{ p.label }}</a></li>
                    <li v-if="whatsapp"><a :href="whatsapp.href" target="_blank" rel="noopener" class="flex items-center gap-2 hover:text-white"><BrandIcon name="whatsapp" :size="18" class="shrink-0" /> {{ whatsapp.label }} <span class="text-xs text-stone-400">(WhatsApp)</span></a></li>
                    <li><a :href="`mailto:${settings.store_email}`" class="flex gap-2 break-all hover:text-white"><AppIcon name="mail" :size="18" class="shrink-0" /> {{ settings.store_email }}</a></li>
                </ul>
                <div v-if="socials.length" class="mt-5">
                    <p class="mb-2 text-xs font-semibold tracking-wide text-white uppercase">{{ $t('footer.followUs') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <a v-for="s in socials" :key="s.key" :href="s.url" target="_blank" rel="noopener noreferrer" class="grid h-9 w-9 place-items-center rounded-full bg-white transition hover:scale-110" :aria-label="s.name" :title="s.name">
                            <BrandIcon :name="s.key" :size="20" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-page flex flex-col items-center justify-between gap-2 py-5 text-xs text-stone-400 sm:flex-row">
                <p>
                    © {{ year }} {{ settings.legal_name || settings.store_name }}. {{ $t('footer.rights') }}
                    <span v-if="settings.fssai_number" class="ml-2 whitespace-nowrap">FSSAI: {{ settings.fssai_number }}</span>
                    <span v-if="settings.gstin" class="ml-2 whitespace-nowrap">GSTIN: {{ settings.gstin }}</span>
                </p>
                <p class="flex items-center gap-3">
                    <span v-if="settings.cod_enabled" class="flex items-center gap-1.5"><AppIcon name="cash" :size="14" /> {{ $t('footer.cod') }}</span>
                    <span v-if="settings.upi_enabled" class="flex items-center gap-1.5"><AppIcon name="qr" :size="14" /> {{ $t('footer.upi') }}</span>
                </p>
            </div>
        </div>
    </footer>
</template>
