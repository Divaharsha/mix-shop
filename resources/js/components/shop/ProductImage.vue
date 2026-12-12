<script setup>
import { computed } from 'vue';
import { paletteFor } from '@/utils/format';
import { useLocaleText } from '@/composables/useLocaleText';

/**
 * Shows the product image (seeded packshot or admin upload), or a branded
 * placeholder (colour by category, with the Tamil name) for products without one.
 */
const props = defineProps({
    src: { type: String, default: null },
    name: { type: [Object, String], default: '' },
    category: { type: String, default: '' },
    compact: { type: Boolean, default: false },
});
const { tr } = useLocaleText();
const colors = computed(() => paletteFor(props.category || tr(props.name)));
const tamilName = computed(() => (typeof props.name === 'object' ? props.name?.ta || props.name?.en : props.name));
</script>

<template>
    <img v-if="src" :src="src" :alt="tr(name)" class="h-full w-full object-cover" loading="lazy" />
    <div
        v-else
        class="relative flex h-full w-full flex-col items-center justify-center overflow-hidden text-center"
        :style="{ backgroundColor: colors[0], color: colors[1] }"
        role="img"
        :aria-label="tr(name)"
    >
        <!-- grain pattern -->
        <svg class="absolute inset-0 h-full w-full opacity-[0.12]" aria-hidden="true">
            <defs>
                <pattern :id="`grain-${category}`" width="28" height="28" patternUnits="userSpaceOnUse" patternTransform="rotate(30)">
                    <ellipse cx="7" cy="7" rx="3" ry="5.5" fill="currentColor" />
                    <ellipse cx="21" cy="21" rx="3" ry="5.5" fill="currentColor" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" :fill="`url(#grain-${category})`" />
        </svg>
        <img v-if="!compact" src="/images/logo.png" alt="" class="relative mb-3 h-16 w-auto rounded-xl bg-white px-2 py-1 shadow-sm" />
        <p v-if="!compact" class="font-tamil relative px-4 text-base leading-snug font-semibold">{{ tamilName }}</p>
        <img v-else src="/images/emblem.png" alt="" class="relative h-3/5 w-3/5 rounded-full bg-white/80 p-0.5" />
    </div>
</template>
