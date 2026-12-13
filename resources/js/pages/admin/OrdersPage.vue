<script setup>
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import { adminApi } from '@/api/services';
import { useResourceList } from '@/composables/useResourceList';
import { formatDate, formatMoney } from '@/utils/format';

const { locale } = useI18n();
const STATUSES = ['pending', 'confirmed', 'packed', 'shipped', 'delivered', 'cancelled'];
const list = useResourceList(adminApi.orders, { status: '', payment_status: '', search: '', from: '', to: '' });
</script>

<template>
    <div>
        <h1 class="mb-6 text-2xl font-bold">{{ $t('admin.orders') }}</h1>

        <div class="mb-4 flex gap-2 overflow-x-auto pb-1">
            <button
                v-for="s in ['', ...STATUSES]"
                :key="s"
                type="button"
                class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-medium"
                :class="list.filters.status === s ? 'border-brand-600 bg-brand-600 text-white' : 'border-stone-300 bg-white text-stone-600'"
                @click="list.filters.status = s; list.apply()"
            >
                {{ s ? $t(`status.${s}`) : $t('common.all') }}
            </button>
            <button
                type="button"
                class="ml-auto flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-sm font-medium"
                :class="list.filters.payment_status === 'verifying' ? 'border-orange-500 bg-orange-500 text-white' : 'border-orange-300 bg-orange-50 text-orange-800'"
                @click="list.filters.payment_status = list.filters.payment_status === 'verifying' ? '' : 'verifying'; list.apply()"
            >
                <AppIcon name="qr" :size="14" /> {{ $t('upi.toVerify') }}
            </button>
        </div>

        <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_160px_160px_auto]" @submit.prevent="list.apply()">
            <input v-model="list.filters.search" type="search" class="input" :placeholder="$t('admin.searchOrders')" />
            <input v-model="list.filters.from" type="date" class="input" :aria-label="$t('admin.from')" />
            <input v-model="list.filters.to" type="date" class="input" :aria-label="$t('admin.to')" :min="list.filters.from || undefined" />
            <button type="submit" class="btn-outline"><AppIcon name="search" :size="16" /> {{ $t('common.search') }}</button>
        </form>

        <div class="card overflow-hidden">
            <LoadingSpinner v-if="list.loading" block />
            <p v-else-if="!list.items.length" class="p-8 text-center text-stone-500">{{ $t('common.noResults') }}</p>
            <div v-else class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>{{ $t('admin.order') }}</th><th>{{ $t('admin.customer') }}</th><th>{{ $t('admin.placed') }}</th><th>{{ $t('admin.items') }}</th><th>{{ $t('common.total') }}</th><th>{{ $t('admin.payment') }}</th><th>{{ $t('common.status') }}</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="o in list.items" :key="o.order_number" class="hover:bg-stone-50">
                            <td><RouterLink :to="{ name: 'admin.order', params: { orderNumber: o.order_number } }" class="font-mono font-semibold text-brand-700 hover:underline">{{ o.order_number }}</RouterLink></td>
                            <td><p class="font-medium">{{ o.customer?.name }}</p><p class="text-xs text-stone-500">{{ o.customer?.phone }}</p></td>
                            <td class="whitespace-nowrap text-stone-500">{{ formatDate(o.placed_at, locale, true) }}</td>
                            <td>{{ o.items_count }}</td>
                            <td class="font-semibold">{{ formatMoney(o.total) }}</td>
                            <td><span class="text-xs uppercase">{{ o.payment_method }}</span> <StatusBadge :status="o.payment_status" kind="payment" /></td>
                            <td><StatusBadge :status="o.status" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <PaginationBar :meta="list.meta" @change="list.goTo" />
    </div>
</template>
