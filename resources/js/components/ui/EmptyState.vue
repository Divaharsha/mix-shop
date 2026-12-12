<script setup>
import AppIcon from './AppIcon.vue';

defineProps({
    icon: { type: String, default: 'package' },
    title: { type: String, required: true },
    text: { type: String, default: '' },
});
</script>

<template>
    <div class="card flex flex-col items-center px-6 py-14 text-center">
        <div class="mb-4 grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-brand-600">
            <AppIcon :name="icon" :size="30" />
        </div>
        <h3 class="text-lg">{{ title }}</h3>
        <p v-if="text" class="mt-1 max-w-md text-sm text-stone-500">{{ text }}</p>
        <div v-if="$slots.default" class="mt-5"><slot /></div>
    </div>
</template>
