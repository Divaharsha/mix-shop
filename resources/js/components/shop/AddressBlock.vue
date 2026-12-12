<script setup>
import AppIcon from '@/components/ui/AppIcon.vue';

defineProps({ address: { type: Object, required: true } });
</script>

<template>
    <address class="text-sm leading-relaxed text-stone-600 not-italic">
        <span class="font-semibold text-ink">{{ address.name }}</span><br />
        {{ address.line1 }}<template v-if="address.line2">, {{ address.line2 }}</template><br />
        <template v-if="address.landmark">{{ address.landmark }}<br /></template>
        {{ address.city }}, {{ address.district }}, {{ address.state }} – {{ address.pincode }}<br />
        <span class="inline-flex items-center gap-1"><AppIcon name="phone" :size="13" /> {{ address.phone }}</span>
    </address>
</template>
