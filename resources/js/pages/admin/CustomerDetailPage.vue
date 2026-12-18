<script setup>
import { onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import AddressBlock from '@/components/shop/AddressBlock.vue';
import { adminApi } from '@/api/services';
import { formatDate, formatMoney } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });
const { locale } = useI18n();
const data = ref(null);
const orders = ref(null);
const ordersMeta = ref(null);
const page = ref(1);

onMounted(async () => {
    data.value = await adminApi.customers.find(props.id);
});
watch(page, async () => {
    orders.value = null;
    const res = await adminApi.orders.list({ customer_id: props.id, page: page.value });
    orders.value = res.data;
    ordersMeta.value = res.meta;
}, { immediate: true });
</script>

<template>
    <div>
        <RouterLink :to="{ name: 'admin.customers' }" class="mb-3 inline-flex items-center gap-1 text-sm text-stone-500 hover:text-brand-600"><AppIcon name="chevron-left" :size="16" /> {{ $t('admin.customers') }}</RouterLink>
        <LoadingSpinner v-if="!data" block />
        <template v-else>
            <div class="card mb-6 flex flex-wrap items-center gap-4 p-5">
                <div class="grid h-14 w-14 place-items-center rounded-full bg-brand-100 text-xl font-bold text-brand-700">{{ data.data.name.charAt(0) }}</div>
                <div class="flex-1">
                    <h1 class="text-xl font-bold">{{ data.data.name }}</h1>
                    <p class="text-sm text-stone-600">{{ [data.data.email, data.data.phone].filter(Boolean).join(' · ') }}</p>
                    <p class="text-xs text-stone-500">{{ $t('admin.joined') }}: {{ formatDate(data.data.created_at, locale) }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="data.data.is_active ? 'bg-leaf-100 text-leaf-700' : 'bg-red-100 text-red-700'">{{ data.data.is_active ? $t('common.active') : $t('common.inactive') }}</span>
            </div>
            <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <section class="card overflow-x-auto">
                    <h2 class="p-5 pb-2 font-semibold">{{ $t('admin.orders') }} ({{ data.data.orders_count }})</h2>
                    <LoadingSpinner v-if="!orders" block />
                    <p v-else-if="!orders.length" class="px-5 pb-5 text-sm text-stone-500">{{ $t('account.noOrders') }}</p>
                    <table v-else class="table-base">
                        <thead><tr><th>{{ $t('admin.order') }}</th><th>{{ $t('admin.placed') }}</th><th>{{ $t('common.total') }}</th><th>{{ $t('common.status') }}</th></tr></thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="o in orders" :key="o.order_number">
                                <td><RouterLink :to="{ name: 'admin.order', params: { orderNumber: o.order_number } }" class="font-mono font-semibold text-brand-700 hover:underline">{{ o.order_number }}</RouterLink></td>
                                <td class="text-stone-500">{{ formatDate(o.placed_at, locale) }}</td>
                                <td>{{ formatMoney(o.total) }}</td>
                                <td><StatusBadge :status="o.status" /></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="px-5 pb-5"><PaginationBar :meta="ordersMeta" @change="(p) => (page = p)" /></div>
                </section>
                <section class="card space-y-4 p-5">
                    <h2 class="font-semibold">{{ $t('account.addresses') }}</h2>
                    <p v-if="!data.addresses.length" class="text-sm text-stone-500">{{ $t('account.noAddresses') }}</p>
                    <AddressBlock v-for="a in data.addresses" :key="a.id" :address="a" class="border-b border-stone-100 pb-3 last:border-0" />
                </section>
            </div>
        </template>
    </div>
</template>
