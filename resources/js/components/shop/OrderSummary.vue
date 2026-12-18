<script setup>
import AppIcon from '@/components/ui/AppIcon.vue';
import { formatMoney } from '@/utils/format';

/** Subtotal / shipping / total box reused by cart, checkout and order pages. */
defineProps({
    totals: { type: Object, required: true }, // { subtotal, shipping_fee (null = varies by location), total }
    showFreeShippingHint: { type: Boolean, default: false },
});
</script>

<template>
    <div>
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-stone-600">{{ $t('cart.subtotal') }}</dt><dd class="font-medium">{{ formatMoney(totals.subtotal) }}</dd></div>
            <div class="flex justify-between">
                <dt class="text-stone-600">{{ $t('cart.shipping') }}</dt>
                <dd v-if="totals.shipping_fee == null" class="text-right font-medium text-stone-600">{{ $t('cart.shippingByLocation') }}</dd>
                <dd v-else class="font-medium" :class="{ 'text-leaf-600': !totals.shipping_fee }">{{ totals.shipping_fee ? formatMoney(totals.shipping_fee) : $t('cart.free') }}</dd>
            </div>
            <div class="flex justify-between border-t border-stone-200 pt-3 text-base"><dt class="font-semibold">{{ $t('cart.total') }}</dt><dd class="font-bold">{{ formatMoney(totals.total) }}</dd></div>
        </dl>
        <p v-if="totals.shipping_fee == null" class="mt-4 flex gap-2 rounded-lg bg-stone-100 px-3 py-2 text-xs text-stone-700">
            <AppIcon name="truck" :size="16" class="shrink-0" /> {{ $t('cart.deliveryFeeNote') }}
        </p>
        <template v-if="showFreeShippingHint && totals.free_shipping_threshold > 0">
            <p v-if="totals.amount_to_free_shipping > 0" class="mt-4 rounded-lg bg-turmeric-100 px-3 py-2 text-xs text-amber-900">
                {{ $t('cart.addMoreForFree', { amount: totals.amount_to_free_shipping }) }}
            </p>
            <p v-else class="mt-4 rounded-lg bg-leaf-50 px-3 py-2 text-xs font-medium text-leaf-700">{{ $t('cart.freeShippingUnlocked') }}</p>
        </template>
    </div>
</template>
