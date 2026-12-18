<script setup>
import AppIcon from '@/components/ui/AppIcon.vue';
import { useRoute } from 'vue-router';
import { useAuth } from '@/stores/auth';

const auth = useAuth();
const route = useRoute();
const isActive = (l) => (l.exact ? route.name === l.name : String(route.name).startsWith(l.name.replace(/s$/, '')));
const links = [
    { name: 'account', icon: 'grid', label: 'account.dashboard', exact: true },
    { name: 'account.orders', icon: 'package', label: 'account.orders' },
    { name: 'wishlist', icon: 'heart', label: 'account.wishlist' },
    { name: 'account.addresses', icon: 'map-pin', label: 'account.addresses' },
    { name: 'account.reviews', icon: 'star', label: 'account.reviews' },
    { name: 'account.profile', icon: 'user', label: 'account.profile' },
];
</script>

<template>
    <!-- minmax(0,1fr) + min-w-0: the scrollable mobile menu must not widen the page (it pushed the layout past the footer) -->
    <div class="container-page grid grid-cols-[minmax(0,1fr)] gap-6 py-8 lg:grid-cols-[240px_minmax(0,1fr)]">
        <aside class="min-w-0 lg:sticky lg:top-32 lg:self-start">
            <div class="card p-4">
                <div class="mb-4 flex items-center gap-3 border-b border-stone-100 pb-4">
                    <div class="grid h-11 w-11 place-items-center rounded-full bg-brand-100 font-bold text-brand-700">{{ auth.user?.name?.charAt(0) }}</div>
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ auth.user?.name }}</p>
                        <p class="truncate text-xs text-stone-500">{{ auth.user?.email || auth.user?.phone }}</p>
                    </div>
                </div>
                <nav class="flex gap-1 overflow-x-auto lg:flex-col">
                    <RouterLink
                        v-for="l in links"
                        :key="l.name"
                        :to="{ name: l.name }"
                        class="flex shrink-0 items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium hover:bg-stone-50"
                        :class="isActive(l) ? 'bg-brand-50 text-brand-700' : 'text-stone-600'"
                    >
                        <AppIcon :name="l.icon" :size="18" /> {{ $t(l.label) }}
                    </RouterLink>
                </nav>
            </div>
        </aside>
        <section class="min-w-0">
            <RouterView />
        </section>
    </div>
</template>
