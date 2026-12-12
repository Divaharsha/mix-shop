<script setup>
import { ref, watch } from 'vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import OrderRow from '@/components/shop/OrderRow.vue';
import { accountApi } from '@/api/services';

const STATUSES = ['', 'pending', 'confirmed', 'packed', 'shipped', 'delivered', 'cancelled'];
const status = ref('');
const page = ref(1);
const orders = ref(null);
const meta = ref(null);

async function load() {
    orders.value = null;
    const res = await accountApi.orders.list({ status: status.value || undefined, page: page.value });
    orders.value = res.data;
    meta.value = res.meta;
}
watch(status, () => { page.value = 1; });
watch([status, page], load, { immediate: true });
</script>

<template>
    <div>
        <h1 class="mb-5 text-2xl font-bold">{{ $t('account.orders') }}</h1>
        <div class="mb-5 flex gap-2 overflow-x-auto pb-1">
            <button
                v-for="s in STATUSES"
                :key="s"
                type="button"
                class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-medium"
                :class="status === s ? 'border-brand-600 bg-brand-600 text-white' : 'border-stone-300 bg-white text-stone-600 hover:border-stone-400'"
                @click="status = s"
            >
                {{ s ? $t(`status.${s}`) : $t('common.all') }}
            </button>
        </div>
        <LoadingSpinner v-if="!orders" block />
        <EmptyState v-else-if="!orders.length" icon="package" :title="$t('account.noOrders')">
            <RouterLink :to="{ name: 'shop' }" class="btn-primary">{{ $t('home.shopNow') }}</RouterLink>
        </EmptyState>
        <div v-else class="space-y-3">
            <OrderRow v-for="o in orders" :key="o.order_number" :order="o" />
            <PaginationBar :meta="meta" @change="(p) => (page = p)" />
        </div>
    </div>
</template>
