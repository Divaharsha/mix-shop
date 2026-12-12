<script setup>
import { useI18n } from 'vue-i18n';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import AppIcon from '@/components/ui/AppIcon.vue';
import { formatDate, formatMoney } from '@/utils/format';

defineProps({ order: { type: Object, required: true } });
const { locale } = useI18n();
</script>

<template>
    <RouterLink :to="{ name: 'account.order', params: { orderNumber: order.order_number } }" class="flex items-center gap-4 rounded-xl border border-stone-200 bg-white p-4 transition hover:border-brand-300 hover:shadow-sm">
        <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-plum-50 text-plum-600"><AppIcon name="package" /></div>
        <div class="min-w-0 flex-1">
            <p class="font-mono text-sm font-semibold">{{ order.order_number }}</p>
            <p class="text-xs text-stone-500">
                {{ $t('account.placedOn', { date: formatDate(order.placed_at, locale) }) }}
                <template v-if="order.items_count"> · {{ $t('account.itemsCount', order.items_count) }}</template>
            </p>
        </div>
        <div class="text-right">
            <p class="font-semibold">{{ formatMoney(order.total) }}</p>
            <StatusBadge :status="order.status" />
        </div>
        <AppIcon name="chevron-right" :size="18" class="text-stone-400" />
    </RouterLink>
</template>
