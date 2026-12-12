<script setup>
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from '@/components/ui/AppIcon.vue';
import LanguageSwitcher from '@/components/layout/LanguageSwitcher.vue';
import { useAuth } from '@/stores/auth';

const auth = useAuth();
const route = useRoute();
const router = useRouter();
const open = ref(false);
watch(() => route.fullPath, () => { open.value = false; });

const links = [
    { name: 'admin', icon: 'chart', label: 'admin.dashboard', exact: true },
    { name: 'admin.orders', icon: 'package', label: 'admin.orders' },
    { name: 'admin.products', icon: 'tag', label: 'admin.products' },
    { name: 'admin.categories', icon: 'grid', label: 'admin.categories' },
    { name: 'admin.customers', icon: 'users', label: 'admin.customers' },
    { name: 'admin.reviews', icon: 'star', label: 'admin.reviews' },
    { name: 'admin.settings', icon: 'settings', label: 'admin.settings' },
];
// "admin.orders" is active for "admin.order" (detail) too.
const isActive = (l) => (l.exact ? route.name === l.name : String(route.name).startsWith(l.name.replace(/s$/, '')));

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <div class="min-h-screen bg-stone-100 lg:pl-64 print:bg-white print:pl-0">
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-ink text-stone-300 transition-transform lg:translate-x-0 print:hidden"
            :class="open ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="px-4 py-5">
                <div class="rounded-xl bg-white px-3 py-2">
                    <img src="/images/logo.png" alt="Mathi" class="mx-auto h-14 w-auto" />
                </div>
                <p class="mt-2 text-center text-xs font-semibold tracking-wider text-stone-400 uppercase">{{ $t('admin.title') }}</p>
            </div>
            <nav class="flex-1 space-y-1 px-3">
                <RouterLink
                    v-for="l in links"
                    :key="l.name"
                    :to="{ name: l.name }"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition"
                    :class="isActive(l) ? 'bg-brand-600 text-white' : 'hover:bg-white/5 hover:text-white'"
                >
                    <AppIcon :name="l.icon" :size="18" /> {{ $t(l.label) }}
                </RouterLink>
            </nav>
            <div class="space-y-2 border-t border-white/10 p-4">
                <RouterLink :to="{ name: 'home' }" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-white/5 hover:text-white"><AppIcon name="home" :size="18" /> {{ $t('admin.viewStore') }}</RouterLink>
                <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-red-300 hover:bg-white/5" @click="logout"><AppIcon name="logout" :size="18" /> {{ $t('nav.logout') }}</button>
            </div>
        </aside>
        <div v-if="open" class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="open = false" />

        <header class="sticky top-0 z-20 flex h-16 print:hidden items-center gap-3 border-b border-stone-200 bg-white px-4 sm:px-6">
            <button type="button" class="btn-ghost -ml-2 p-2 lg:hidden" @click="open = true"><AppIcon name="menu" /></button>
            <p class="font-semibold">{{ auth.user?.name }}</p>
            <div class="ml-auto"><LanguageSwitcher /></div>
        </header>
        <main class="p-4 sm:p-6">
            <RouterView />
        </main>
    </div>
</template>
