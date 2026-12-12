<script setup>
import { onMounted, ref } from 'vue';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import OrderRow from '@/components/shop/OrderRow.vue';
import { accountApi } from '@/api/services';
import { useAuth } from '@/stores/auth';
import { formatMoney } from '@/utils/format';

const auth = useAuth();
const data = ref(null);

onMounted(async () => {
    data.value = await accountApi.dashboard();
});

const cards = [
    { key: 'orders', icon: 'package', color: 'bg-plum-50 text-plum-600' },
    { key: 'active', stat: 'active_orders', icon: 'truck', color: 'bg-sky-50 text-sky-600' },
    { key: 'delivered', icon: 'check-circle', color: 'bg-leaf-50 text-leaf-600' },
    { key: 'spent', stat: 'total_spent', icon: 'cash', color: 'bg-brand-50 text-brand-600', money: true },
];
</script>

<template>
    <div>
        <h1 class="text-2xl font-bold">{{ $t('account.welcome', { name: auth.user?.name?.split(' ')[0] }) }}</h1>
        <LoadingSpinner v-if="!data" block />
        <template v-else>
            <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div v-for="c in cards" :key="c.key" class="card p-5">
                    <div class="mb-3 grid h-10 w-10 place-items-center rounded-xl" :class="c.color"><AppIcon :name="c.icon" /></div>
                    <p class="text-2xl font-bold">{{ c.money ? formatMoney(data.stats[c.stat]) : data.stats[c.stat || c.key] }}</p>
                    <p class="text-sm text-stone-500">{{ $t(`account.stats.${c.key}`) }}</p>
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <RouterLink :to="{ name: 'wishlist' }" class="card flex items-center gap-3 p-4 hover:border-brand-300">
                    <AppIcon name="heart" class="text-brand-600" /> {{ $t('account.stats.wishlist') }}: <b>{{ data.stats.wishlist }}</b>
                </RouterLink>
                <RouterLink :to="{ name: 'account.reviews' }" class="card flex items-center gap-3 p-4 hover:border-brand-300">
                    <AppIcon name="star" class="text-turmeric-500" /> {{ $t('account.stats.reviews') }}: <b>{{ data.stats.reviews }}</b>
                </RouterLink>
            </div>

            <section class="mt-8">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg">{{ $t('account.recentOrders') }}</h2>
                    <RouterLink v-if="data.recent_orders.length" :to="{ name: 'account.orders' }" class="text-sm font-semibold text-brand-600 hover:underline">{{ $t('common.viewAll') }}</RouterLink>
                </div>
                <p v-if="!data.recent_orders.length" class="card p-6 text-stone-500">
                    {{ $t('account.noOrders') }}
                    <RouterLink :to="{ name: 'shop' }" class="ml-1 font-semibold text-brand-600">{{ $t('home.shopNow') }} →</RouterLink>
                </p>
                <div v-else class="space-y-3">
                    <OrderRow v-for="o in data.recent_orders" :key="o.order_number" :order="o" />
                </div>
            </section>
        </template>
    </div>
</template>
