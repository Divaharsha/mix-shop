<script setup>
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from '@/components/ui/AppIcon.vue';
import LanguageSwitcher from './LanguageSwitcher.vue';
import { useAuth } from '@/stores/auth';
import { useCart } from '@/stores/cart';
import { useWishlist } from '@/stores/wishlist';
import { useToast } from '@/stores/toast';
import { useI18n } from 'vue-i18n';

const auth = useAuth();
const cart = useCart();
const wishlist = useWishlist();
const toast = useToast();
const route = useRoute();
const router = useRouter();
const { t } = useI18n();

const mobileOpen = ref(false);
const userMenu = ref(false);
const search = ref(route.query.search || '');

watch(() => route.fullPath, () => { mobileOpen.value = false; userMenu.value = false; });
watch(() => route.query.search, (v) => { search.value = v || ''; });

function submitSearch() {
    router.push({ name: 'shop', query: search.value.trim() ? { search: search.value.trim() } : {} });
}

async function logout() {
    await auth.logout();
    toast.info(t('auth.loggedOut'));
    router.push({ name: 'home' });
}

const links = [
    { to: { name: 'home' }, label: 'nav.home' },
    { to: { name: 'shop' }, label: 'nav.shop' },
    { to: { name: 'about' }, label: 'nav.about' },
];
</script>

<template>
    <header class="sticky top-0 z-40 border-b border-stone-200/70 bg-white/95 backdrop-blur">
        <div class="bg-plum-700 text-white">
            <div class="container-page flex h-9 items-center justify-between text-xs">
                <p class="flex items-center gap-1.5"><AppIcon name="truck" :size="14" /> {{ $t('footer.cod') }}</p>
                <LanguageSwitcher dark />
            </div>
        </div>

        <div class="container-page flex h-16 items-center gap-4 lg:h-20">
            <button type="button" class="btn-ghost -ml-2 p-2 lg:hidden" :aria-label="$t('nav.menu')" @click="mobileOpen = !mobileOpen">
                <AppIcon :name="mobileOpen ? 'x' : 'menu'" />
            </button>

            <RouterLink :to="{ name: 'home' }" class="shrink-0" aria-label="Mathi home">
                <img src="/images/logo.png" alt="Mathi — SHG product" class="h-11 w-auto lg:h-16" />
            </RouterLink>

            <nav class="ml-4 hidden items-center gap-6 lg:flex">
                <RouterLink v-for="l in links" :key="l.label" :to="l.to" class="text-sm font-medium text-stone-600 hover:text-brand-600" exact-active-class="!text-brand-600">
                    {{ $t(l.label) }}
                </RouterLink>
            </nav>

            <form class="relative ml-auto hidden max-w-sm flex-1 md:block" role="search" @submit.prevent="submitSearch">
                <input v-model="search" type="search" class="input rounded-full pl-10" :placeholder="$t('shop.searchPlaceholder')" :aria-label="$t('common.search')" />
                <AppIcon name="search" :size="18" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-stone-400" />
            </form>

            <div class="ml-auto flex items-center gap-1 md:ml-2">
                <RouterLink :to="{ name: 'wishlist' }" class="btn-ghost relative p-2" :aria-label="$t('nav.wishlist')">
                    <AppIcon name="heart" />
                    <span v-if="wishlist.count" class="absolute -top-0.5 -right-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-brand-600 px-1 text-[10px] font-bold text-white">{{ wishlist.count }}</span>
                </RouterLink>
                <RouterLink :to="{ name: 'cart' }" class="btn-ghost relative p-2" :aria-label="$t('nav.cart')">
                    <AppIcon name="cart" />
                    <span v-if="cart.count" class="absolute -top-0.5 -right-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-brand-600 px-1 text-[10px] font-bold text-white">{{ cart.count }}</span>
                </RouterLink>

                <div v-if="auth.isLoggedIn" class="relative">
                    <button type="button" class="btn-ghost gap-1.5 p-2" :aria-expanded="userMenu" @click="userMenu = !userMenu">
                        <AppIcon name="user" />
                        <span class="hidden max-w-28 truncate text-sm lg:inline">{{ auth.user.name.split(' ')[0] }}</span>
                        <AppIcon name="chevron-down" :size="14" class="hidden lg:block" />
                    </button>
                    <div v-if="userMenu" class="absolute right-0 mt-2 w-52 overflow-hidden rounded-xl border border-stone-200 bg-white py-1 text-sm shadow-lg" @click="userMenu = false">
                        <RouterLink v-if="auth.isAdmin" :to="{ name: 'admin' }" class="flex items-center gap-2 px-4 py-2 font-semibold text-plum-700 hover:bg-stone-50"><AppIcon name="grid" :size="16" />{{ $t('nav.admin') }}</RouterLink>
                        <RouterLink :to="{ name: 'account' }" class="flex items-center gap-2 px-4 py-2 hover:bg-stone-50"><AppIcon name="user" :size="16" />{{ $t('nav.account') }}</RouterLink>
                        <RouterLink :to="{ name: 'account.orders' }" class="flex items-center gap-2 px-4 py-2 hover:bg-stone-50"><AppIcon name="package" :size="16" />{{ $t('nav.myOrders') }}</RouterLink>
                        <button type="button" class="flex w-full items-center gap-2 px-4 py-2 text-left text-red-600 hover:bg-red-50" @click="logout"><AppIcon name="logout" :size="16" />{{ $t('nav.logout') }}</button>
                    </div>
                </div>
                <RouterLink v-else :to="{ name: 'login' }" class="btn-primary ml-1 hidden sm:inline-flex">{{ $t('nav.login') }}</RouterLink>
                <RouterLink v-if="!auth.isLoggedIn" :to="{ name: 'login' }" class="btn-ghost p-2 sm:hidden" :aria-label="$t('nav.login')"><AppIcon name="user" /></RouterLink>
            </div>
        </div>

        <!-- Mobile drawer -->
        <div v-if="mobileOpen" class="border-t border-stone-200 bg-white lg:hidden">
            <div class="container-page space-y-3 py-4">
                <form class="relative" role="search" @submit.prevent="submitSearch">
                    <input v-model="search" type="search" class="input rounded-full pl-10" :placeholder="$t('shop.searchPlaceholder')" />
                    <AppIcon name="search" :size="18" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-stone-400" />
                </form>
                <RouterLink v-for="l in links" :key="l.label" :to="l.to" class="block rounded-lg px-2 py-2 font-medium hover:bg-stone-50">{{ $t(l.label) }}</RouterLink>
                <template v-if="auth.isLoggedIn">
                    <RouterLink v-if="auth.isAdmin" :to="{ name: 'admin' }" class="block rounded-lg px-2 py-2 font-semibold text-plum-700">{{ $t('nav.admin') }}</RouterLink>
                    <RouterLink :to="{ name: 'account' }" class="block rounded-lg px-2 py-2 font-medium hover:bg-stone-50">{{ $t('nav.account') }}</RouterLink>
                    <button type="button" class="block w-full rounded-lg px-2 py-2 text-left font-medium text-red-600" @click="logout">{{ $t('nav.logout') }}</button>
                </template>
                <div v-else class="flex gap-2">
                    <RouterLink :to="{ name: 'login' }" class="btn-primary flex-1">{{ $t('nav.login') }}</RouterLink>
                    <RouterLink :to="{ name: 'register' }" class="btn-outline flex-1">{{ $t('nav.register') }}</RouterLink>
                </div>
            </div>
        </div>
    </header>
</template>
