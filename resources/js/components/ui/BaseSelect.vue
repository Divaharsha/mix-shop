<script setup>
import { useId } from 'vue';

defineProps({
    modelValue: { type: [String, Number, null], default: '' },
    label: { type: String, default: '' },
    options: { type: Array, default: () => [] }, // [{ value, label }]
    placeholder: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);
const id = useId();
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="label">
            {{ label }}<span v-if="required" class="text-brand-600"> *</span>
        </label>
        <select
            :id="id"
            :value="modelValue ?? ''"
            class="input pr-8"
            :class="{ 'input-error': error }"
            @change="emit('update:modelValue', $event.target.value)"
        >
            <option v-if="placeholder" value="">{{ placeholder }}</option>
            <option v-for="opt in options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
        <p v-if="error" class="field-error">{{ error }}</p>
    </div>
</template>
