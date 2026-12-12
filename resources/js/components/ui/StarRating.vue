<script setup>
import { ref } from 'vue';
import AppIcon from './AppIcon.vue';

/** Read-only display (value) or input (v-model with interactive). */
const props = defineProps({
    value: { type: Number, default: 0 },
    modelValue: { type: Number, default: 0 },
    interactive: { type: Boolean, default: false },
    size: { type: Number, default: 16 },
});
const emit = defineEmits(['update:modelValue']);
const hover = ref(0);

const current = () => (props.interactive ? hover.value || props.modelValue : props.value);
const fill = (i) => Math.max(0, Math.min(1, current() - (i - 1)));
</script>

<template>
    <div class="inline-flex items-center gap-0.5" :aria-label="`${interactive ? modelValue : value} / 5`" @mouseleave="hover = 0">
        <component
            :is="interactive ? 'button' : 'span'"
            v-for="i in 5"
            :key="i"
            :type="interactive ? 'button' : undefined"
            class="relative inline-block"
            :class="interactive ? 'cursor-pointer p-0.5 transition hover:scale-110' : ''"
            :aria-label="interactive ? `${i}` : undefined"
            @mouseenter="interactive && (hover = i)"
            @click="interactive && emit('update:modelValue', i)"
        >
            <AppIcon name="star" :size="size" class="text-stone-300" filled />
            <span class="absolute inset-0 overflow-hidden" :class="interactive ? 'p-0.5' : ''" :style="{ width: `${fill(i) * 100}%` }">
                <AppIcon name="star" :size="size" class="text-turmeric-500" filled />
            </span>
        </component>
    </div>
</template>
