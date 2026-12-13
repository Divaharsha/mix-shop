<script setup>
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import TrendChart from '@/components/admin/TrendChart.vue';
import { adminApi } from '@/api/services';
import { useLocaleText } from '@/composables/useLocaleText';
import { formatDate, formatMoney } from '@/utils/format';

const { locale } = useI18n();
const { tr } = useLocaleText();
const data = ref(null);

onMounted(async () => {
    data.value = await adminApi.dashboard();
});

const tiles = [
    { key: 'revenue_month', icon: 'cash', money: true },
    { key: 'orders_today', icon: 'package' },
    { key: 'pending_orders', icon: 'clipboard', link: { name: 'admin.orders', query: { status: 'pending' } } },
    { key: 'pending_cod_amount', icon: 'truck', money: true },
    { key: 'revenue_total', icon: 'chart', money: true },
    { key: 'orders_total', icon: 'package' },
    { key: 'customers', icon: 'users', link: { name: 'admin.customers' } },
    { key: 'average_order_value', icon: 'tag', money: true },
];
const statusMax = computed(() => Math.max(1, ...Object.values(data.value?.orders_by_status || {})));
</script>

<template>
    <div>
        <h1 class="mb-6 text-2xl font-bold">{{ $t('admin.dashboard') }}</h1>
        <LoadingSpinner v-if="!data" block />
        <template v-else>
            <RouterLink
                v-if="data.summary.upi_to_verify"
                :to="{ name: 'admin.orders', query: { payment_status: 'verifying' } }"
                class="mb-4 flex items-center gap-3 rounded-2xl border border-orange-200 bg-orange-50 p-4 text-orange-900 hover:border-orange-400"
            >
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-orange-500 text-white"><AppIcon name="qr" :size="20" /></span>
                <span class="flex-1 font-semibold">{{ $t('upi.dashboardAlert', { n: data.summary.upi_to_verify }, data.summary.upi_to_verify) }}</span>
                <AppIcon name="arrow-right" :size="18" />
            </RouterLink>
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <component :is="t.link ? 'RouterLink' : 'div'" v-for="t in tiles" :key="t.key" :to="t.link" class="card p-5" :class="{ 'hover:border-brand-300': t.link }">
                    <div class="flex items-center justify-between text-stone-500">
                        <p class="text-sm">{{ $t(`admin.summary.${t.key}`) }}</p>
                        <AppIcon :name="t.icon" :size="18" />
                    </div>
                    <p class="mt-2 text-2xl font-bold">{{ t.money ? formatMoney(data.summary[t.key]) : data.summary[t.key] }}</p>
                </component>
            </div>

            <div class="mt-6 grid gap-6 xl:grid-cols-3">
                <section class="card p-5 xl:col-span-2">
                    <h2 class="mb-4 font-semibold">{{ $t('admin.salesTrend') }}</h2>
                    <TrendChart :points="data.sales_trend" />
                </section>
                <section class="card p-5">
                    <h2 class="mb-4 font-semibold">{{ $t('admin.ordersByStatus') }}</h2>
                    <ul class="space-y-3">
                        <li v-for="(count, status) in data.orders_by_status" :key="status">
                            <RouterLink :to="{ name: 'admin.orders', query: { status } }" class="block">
                                <div class="mb-1 flex justify-between text-sm"><span>{{ $t(`status.${status}`) }}</span><span class="font-semibold tabular-nums">{{ count }}</span></div>
                                <div class="h-2 overflow-hidden rounded-full bg-stone-100"><div class="h-full rounded-full bg-plum-500" :style="{ width: `${(count / statusMax) * 100}%` }" /></div>
                            </RouterLink>
                        </li>
                    </ul>
                </section>
            </div>

            <div class="mt-6 grid gap-6 xl:grid-cols-3">
                <section class="card overflow-hidden xl:col-span-2">
                    <div class="flex items-center justify-between p-5 pb-3">
                        <h2 class="font-semibold">{{ $t('admin.recentOrders') }}</h2>
                        <RouterLink :to="{ name: 'admin.orders' }" class="text-sm font-semibold text-brand-600">{{ $t('common.viewAll') }}</RouterLink>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead><tr><th>{{ $t('admin.order') }}</th><th>{{ $t('admin.customer') }}</th><th>{{ $t('admin.placed') }}</th><th>{{ $t('common.total') }}</th><th>{{ $t('common.status') }}</th></tr></thead>
                            <tbody class="divide-y divide-stone-100">
                                <tr v-for="o in data.recent_orders" :key="o.order_number" class="hover:bg-stone-50">
                                    <td><RouterLink :to="{ name: 'admin.order', params: { orderNumber: o.order_number } }" class="font-mono font-semibold text-brand-700 hover:underline">{{ o.order_number }}</RouterLink></td>
                                    <td>{{ o.customer?.name }}</td>
                                    <td class="whitespace-nowrap text-stone-500">{{ formatDate(o.placed_at, locale) }}</td>
                                    <td class="font-medium">{{ formatMoney(o.total) }}</td>
                                    <td><StatusBadge :status="o.status" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <div class="space-y-6">
                    <section class="card p-5">
                        <h2 class="mb-3 font-semibold">{{ $t('admin.topProducts') }}</h2>
                        <ol class="space-y-2 text-sm">
                            <li v-for="(p, i) in data.top_products" :key="p.product_id" class="flex items-center gap-3">
                                <span class="grid h-6 w-6 place-items-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">{{ i + 1 }}</span>
                                <span class="flex-1 truncate">{{ tr(p.name) }}</span>
                                <span class="text-stone-500">{{ $t('admin.sold', { n: p.quantity }) }}</span>
                            </li>
                        </ol>
                    </section>
                    <section class="card p-5">
                        <h2 class="mb-3 flex items-center gap-2 font-semibold"><AppIcon name="alert" :size="18" class="text-amber-600" /> {{ $t('admin.lowStock') }}</h2>
                        <p v-if="!data.low_stock.length" class="text-sm text-stone-500">{{ $t('admin.noLowStock') }}</p>
                        <ul v-else class="space-y-2 text-sm">
                            <li v-for="v in data.low_stock" :key="v.variant_id" class="flex justify-between gap-2">
                                <RouterLink :to="{ name: 'admin.products.edit', params: { id: v.product_id } }" class="truncate hover:text-brand-600">{{ tr(v.name) }} · {{ v.label }}</RouterLink>
                                <span class="font-semibold" :class="v.stock === 0 ? 'text-red-600' : 'text-amber-700'">{{ v.stock }}</span>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </template>
    </div>
</template>
