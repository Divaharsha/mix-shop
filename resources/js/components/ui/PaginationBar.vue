<script setup>
import AppIcon from './AppIcon.vue';

/** Works with Laravel paginator "meta" ({ current_page, last_page }). */
defineProps({ meta: { type: Object, default: null } });
const emit = defineEmits(['change']);
</script>

<template>
    <nav v-if="meta && meta.last_page > 1" class="mt-6 flex items-center justify-center gap-3" aria-label="pagination">
        <button type="button" class="btn-outline btn-sm" :disabled="meta.current_page <= 1" @click="emit('change', meta.current_page - 1)">
            <AppIcon name="chevron-left" :size="16" /> {{ $t('common.previous') }}
        </button>
        <span class="text-sm text-stone-600">{{ $t('common.page', { page: meta.current_page, total: meta.last_page }) }}</span>
        <button type="button" class="btn-outline btn-sm" :disabled="meta.current_page >= meta.last_page" @click="emit('change', meta.current_page + 1)">
            {{ $t('common.next') }} <AppIcon name="chevron-right" :size="16" />
        </button>
    </nav>
</template>
