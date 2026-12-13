<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

/** Coloured pill for order status / payment status. */
const props = defineProps({
    status: { type: String, required: true },
    kind: { type: String, default: 'order' }, // order | payment
});
const { t } = useI18n();

const colors = {
    pending: 'bg-amber-100 text-amber-800',
    confirmed: 'bg-sky-100 text-sky-800',
    packed: 'bg-plum-100 text-plum-700',
    shipped: 'bg-indigo-100 text-indigo-800',
    delivered: 'bg-leaf-100 text-leaf-700',
    cancelled: 'bg-red-100 text-red-700',
    verifying: 'bg-orange-100 text-orange-800',
    paid: 'bg-leaf-100 text-leaf-700',
    failed: 'bg-red-100 text-red-700',
    refunded: 'bg-stone-200 text-stone-700',
};
const label = computed(() => t(`${props.kind === 'payment' ? 'payment' : 'status'}.${props.status}`));
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="colors[status] || 'bg-stone-100 text-stone-700'">
        {{ label }}
    </span>
</template>
