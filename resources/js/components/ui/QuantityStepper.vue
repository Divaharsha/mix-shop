<script setup>
import AppIcon from './AppIcon.vue';

const props = defineProps({
    modelValue: { type: Number, required: true },
    min: { type: Number, default: 1 },
    max: { type: Number, default: 20 },
    disabled: { type: Boolean, default: false },
    small: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const set = (v) => {
    const next = Math.max(props.min, Math.min(props.max, v));
    if (next !== props.modelValue) emit('update:modelValue', next);
};
</script>

<template>
    <div class="inline-flex items-center rounded-xl border border-stone-300 bg-white" :class="{ 'opacity-60': disabled }">
        <button type="button" class="grid place-items-center text-stone-600 hover:text-brand-600 disabled:opacity-40" :class="small ? 'h-8 w-8' : 'h-10 w-10'" :disabled="disabled || modelValue <= min" :aria-label="'-'" @click="set(modelValue - 1)">
            <AppIcon name="minus" :size="16" />
        </button>
        <span class="min-w-8 text-center text-sm font-semibold tabular-nums" aria-live="polite">{{ modelValue }}</span>
        <button type="button" class="grid place-items-center text-stone-600 hover:text-brand-600 disabled:opacity-40" :class="small ? 'h-8 w-8' : 'h-10 w-10'" :disabled="disabled || modelValue >= max" :aria-label="'+'" @click="set(modelValue + 1)">
            <AppIcon name="plus" :size="16" />
        </button>
    </div>
</template>
