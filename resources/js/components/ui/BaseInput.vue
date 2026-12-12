<script setup>
import { computed, useId } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: '' },
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    required: { type: Boolean, default: false },
    textarea: { type: Boolean, default: false },
    rows: { type: Number, default: 3 },
});
const emit = defineEmits(['update:modelValue', 'blur']);
defineOptions({ inheritAttrs: false });

const id = useId();
const value = computed({
    get: () => props.modelValue ?? '',
    set: (v) => emit('update:modelValue', v),
});
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="label">
            {{ label }}<span v-if="required" class="text-brand-600"> *</span>
        </label>
        <textarea
            v-if="textarea"
            :id="id"
            v-model="value"
            :rows="rows"
            v-bind="$attrs"
            class="input"
            :class="{ 'input-error': error }"
            :aria-invalid="!!error"
            @blur="emit('blur')"
        />
        <input
            v-else
            :id="id"
            v-model="value"
            :type="type"
            v-bind="$attrs"
            class="input"
            :class="{ 'input-error': error }"
            :aria-invalid="!!error"
            @blur="emit('blur')"
        />
        <p v-if="error" class="field-error">{{ error }}</p>
        <p v-else-if="hint" class="mt-1 text-xs text-stone-500">{{ hint }}</p>
    </div>
</template>
