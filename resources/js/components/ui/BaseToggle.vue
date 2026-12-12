<script setup>
defineProps({
    modelValue: { type: Boolean, default: false },
    label: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <label class="inline-flex cursor-pointer items-center gap-3 select-none">
        <button
            type="button"
            role="switch"
            :aria-checked="modelValue"
            class="relative h-6 w-11 rounded-full transition"
            :class="modelValue ? 'bg-leaf-500' : 'bg-stone-300'"
            @click="emit('update:modelValue', !modelValue)"
        >
            <span class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition" :class="{ 'translate-x-5': modelValue }" />
        </button>
        <span v-if="label" class="text-sm text-stone-700">{{ label }}</span>
    </label>
</template>
