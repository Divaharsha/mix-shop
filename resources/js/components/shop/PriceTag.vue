<script setup>
import { computed } from 'vue';
import { formatMoney, discountPercent } from '@/utils/format';

const props = defineProps({
    price: { type: Number, default: null },
    mrp: { type: Number, default: null },
    large: { type: Boolean, default: false },
    prefix: { type: String, default: '' },
});
const off = computed(() => discountPercent(props.price, props.mrp));
</script>

<template>
    <div v-if="price !== null" class="flex flex-wrap items-baseline gap-x-2">
        <span v-if="prefix" class="text-xs text-stone-500">{{ prefix }}</span>
        <span class="font-bold text-ink" :class="large ? 'text-3xl' : 'text-lg'">{{ formatMoney(price) }}</span>
        <template v-if="off > 0">
            <span class="text-sm text-stone-400 line-through">{{ formatMoney(mrp) }}</span>
            <span class="text-xs font-semibold text-leaf-600">{{ off }}% off</span>
        </template>
    </div>
</template>
