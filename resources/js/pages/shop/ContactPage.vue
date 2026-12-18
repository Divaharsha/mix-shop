<script setup>
import { computed } from 'vue';
import AppIcon from '@/components/ui/AppIcon.vue';
import PolicyNav from '@/components/shop/PolicyNav.vue';
import { useStoreInfo } from '@/composables/useStoreInfo';
import { useContacts } from '@/composables/useContacts';
import BrandIcon from '@/components/ui/BrandIcon.vue';

const info = useStoreInfo();

const { phones, whatsapp, socials } = useContacts();
const legalRows = computed(() => [
    { label: 'legal.legalName', value: info.value.legal },
    { label: 'legal.fssai', value: info.value.fssai },
    { label: 'legal.gstin', value: info.value.gstin },
    { label: 'legal.grievanceOfficer', value: info.value.grievance },
].filter((r) => r.value));
</script>

<template>
    <div class="container-page py-10">
        <div class="grid grid-cols-[minmax(0,1fr)] gap-8 lg:grid-cols-[240px_minmax(0,1fr)]">
            <PolicyNav current="contact" class="order-2 lg:order-1" />

            <div class="order-1 space-y-6 lg:order-2">
                <div class="card p-6 sm:p-10">
                    <h1 class="section-title">{{ $t('policy.titles.contact') }}</h1>
                    <p class="mt-3 max-w-2xl text-stone-600">{{ $t('contact.lead') }}</p>

                    <div class="mt-8 grid gap-4 sm:grid-cols-2">
                        <div class="flex gap-4 rounded-2xl border border-stone-200 p-5">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-100 text-brand-700"><AppIcon name="phone" /></span>
                            <span>
                                <span class="block text-sm text-stone-500">{{ $t('contact.call') }}</span>
                                <a v-for="p in phones" :key="p.href" :href="p.href" class="block font-semibold hover:text-brand-600">{{ p.label }}</a>
                                <span class="block text-xs text-stone-500">{{ info.hours }}</span>
                            </span>
                        </div>
                        <a v-if="whatsapp" :href="whatsapp.href" target="_blank" rel="noopener" class="flex gap-4 rounded-2xl border border-stone-200 p-5 transition hover:border-leaf-300 hover:bg-leaf-50/40">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-leaf-100"><BrandIcon name="whatsapp" :size="24" /></span>
                            <span>
                                <span class="block text-sm text-stone-500">WhatsApp · {{ whatsapp.label }}</span>
                                <span class="block font-semibold">{{ $t('contact.whatsapp') }}</span>
                                <span class="block text-xs text-stone-500">{{ $t('contact.whatsappHint') }}</span>
                            </span>
                        </a>
                        <a :href="`mailto:${info.email}`" class="flex gap-4 rounded-2xl border border-stone-200 p-5 transition hover:border-plum-300 hover:bg-plum-50/40">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-plum-100 text-plum-700"><AppIcon name="mail" /></span>
                            <span class="min-w-0">
                                <span class="block text-sm text-stone-500">{{ $t('contact.email') }}</span>
                                <span class="block truncate font-semibold">{{ info.email }}</span>
                                <span class="block text-xs text-stone-500">{{ $t('contact.emailHint') }}</span>
                            </span>
                        </a>
                        <div class="flex gap-4 rounded-2xl border border-stone-200 p-5">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-turmeric-100 text-ink"><AppIcon name="map-pin" /></span>
                            <span>
                                <span class="block text-sm text-stone-500">{{ $t('contact.address') }}</span>
                                <span class="block font-semibold">{{ info.address }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div v-if="socials.length" class="card flex flex-wrap items-center gap-3 p-6 sm:px-8">
                    <h2 class="mr-2 text-lg font-semibold">{{ $t('footer.followUs') }}</h2>
                    <a v-for="s in socials" :key="s.key" :href="s.url" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 rounded-full border border-stone-200 px-3.5 py-2 text-sm font-medium transition hover:border-stone-300 hover:bg-stone-50">
                        <BrandIcon :name="s.key" :size="20" /> {{ s.name }}
                    </a>
                </div>

                <div class="card p-6 sm:p-8">
                    <h2 class="text-lg font-semibold">{{ $t('contact.orderHelp') }}</h2>
                    <ul class="mt-3 space-y-2 text-sm text-stone-700">
                        <li v-for="(line, i) in $tm('contact.tips')" :key="i" class="flex gap-2.5">
                            <AppIcon name="check-circle" :size="18" class="shrink-0 text-leaf-600" /> {{ $rt(line) }}
                        </li>
                    </ul>
                    <RouterLink :to="{ name: 'account.orders' }" class="btn-outline btn-sm mt-5">{{ $t('account.orders') }}</RouterLink>
                </div>

                <div v-if="legalRows.length" class="card p-6 sm:p-8">
                    <h2 class="text-lg font-semibold">{{ $t('legal.title') }}</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div v-for="r in legalRows" :key="r.label">
                            <dt class="text-stone-500">{{ $t(r.label) }}</dt>
                            <dd class="font-medium">{{ r.value }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</template>
