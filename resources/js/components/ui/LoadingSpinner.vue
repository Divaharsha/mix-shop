<script setup>
defineProps({ block: { type: Boolean, default: false } });
</script>

<template>
    <div :class="block ? 'flex justify-center py-16' : 'inline-flex'" role="status" :aria-label="$t('common.loading')">
        <span class="h-6 w-6 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600" />
    </div>
</template>
