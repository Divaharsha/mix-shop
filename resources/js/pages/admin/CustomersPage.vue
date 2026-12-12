<script setup>
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import { adminApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useResourceList } from '@/composables/useResourceList';
import { useToast } from '@/stores/toast';
import { formatDate, formatMoney } from '@/utils/format';

const { locale } = useI18n();
const toast = useToast();
const list = useResourceList(adminApi.customers, { search: '' });

async function toggle(customer) {
    try {
        const res = await adminApi.customers.toggle(customer.id);
        customer.is_active = res.is_active;
        toast.success(res.message);
    } catch (e) {
        toast.error(errorMessage(e));
    }
}
</script>

<template>
    <div>
        <h1 class="mb-6 text-2xl font-bold">{{ $t('admin.customers') }}</h1>
        <form class="card mb-4 flex gap-3 p-4" @submit.prevent="list.apply()">
            <input v-model="list.filters.search" type="search" class="input" :placeholder="$t('admin.searchCustomers')" />
            <button type="submit" class="btn-outline"><AppIcon name="search" :size="16" /> {{ $t('common.search') }}</button>
        </form>
        <div class="card overflow-hidden">
            <LoadingSpinner v-if="list.loading" block />
            <p v-else-if="!list.items.length" class="p-8 text-center text-stone-500">{{ $t('common.noResults') }}</p>
            <div v-else class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>{{ $t('admin.customer') }}</th><th>{{ $t('auth.phone') }}</th><th>{{ $t('admin.joined') }}</th><th>{{ $t('admin.ordersCount') }}</th><th>{{ $t('admin.spent') }}</th><th>{{ $t('common.status') }}</th><th class="text-right">{{ $t('common.actions') }}</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="c in list.items" :key="c.id" class="hover:bg-stone-50">
                            <td><RouterLink :to="{ name: 'admin.customer', params: { id: c.id } }" class="font-semibold hover:text-brand-600">{{ c.name }}</RouterLink><p class="text-xs text-stone-500">{{ c.email }}</p></td>
                            <td>{{ c.phone }}</td>
                            <td class="whitespace-nowrap text-stone-500">{{ formatDate(c.created_at, locale) }}</td>
                            <td>{{ c.orders_count }}</td>
                            <td class="font-medium">{{ formatMoney(c.total_spent) }}</td>
                            <td><span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="c.is_active ? 'bg-leaf-100 text-leaf-700' : 'bg-red-100 text-red-700'">{{ c.is_active ? $t('common.active') : $t('common.inactive') }}</span></td>
                            <td class="text-right"><button type="button" class="btn-outline btn-sm" @click="toggle(c)">{{ c.is_active ? $t('admin.disable') : $t('admin.enable') }}</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <PaginationBar :meta="list.meta" @change="list.goTo" />
    </div>
</template>
