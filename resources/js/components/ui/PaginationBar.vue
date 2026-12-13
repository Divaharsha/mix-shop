<script setup>
import { computed } from 'vue';
import AppIcon from './AppIcon.vue';

/**
 * Works with Laravel paginator "meta" ({ current_page, last_page, from, to, total }).
 * Always shows "Showing 1–15 of 42" so the size of the list is visible; page buttons appear once there is a second page.
 */
const props = defineProps({ meta: { type: Object, default: null } });
const emit = defineEmits(['change']);

/** 1 … 4 5 6 … 20 */
const pages = computed(() => {
    const m = props.meta;
    if (!m || m.last_page <= 1) return [];
    const keep = new Set([1, m.last_page, m.current_page - 1, m.current_page, m.current_page + 1]);
    const list = [];
    for (let p = 1; p <= m.last_page; p++) {
        if (keep.has(p)) list.push(p);
        else if (list[list.length - 1] !== '…') list.push('…');
    }
    return list;
});

const go = (p) => {
    if (p !== props.meta.current_page && p >= 1 && p <= props.meta.last_page) emit('change', p);
};
</script>

<template>
    <nav v-if="meta && meta.total > 0" class="mt-6 flex flex-col items-center justify-between gap-3 sm:flex-row" :aria-label="$t('common.pagination')">
        <p class="text-sm text-stone-500">{{ $t('common.showing', { from: meta.from, to: meta.to, total: meta.total }) }}</p>

        <div v-if="meta.last_page > 1" class="flex items-center gap-1.5">
            <button type="button" class="btn-outline btn-sm" :disabled="meta.current_page <= 1" :aria-label="$t('common.previous')" @click="go(meta.current_page - 1)">
                <AppIcon name="chevron-left" :size="16" /> <span class="hidden sm:inline">{{ $t('common.previous') }}</span>
            </button>
            <template v-for="(p, i) in pages" :key="i">
                <span v-if="p === '…'" class="hidden px-1 text-stone-400 sm:inline">…</span>
                <button
                    v-else
                    type="button"
                    class="hidden h-8 min-w-8 rounded-lg px-2 text-sm font-semibold transition sm:inline-block"
                    :class="p === meta.current_page ? 'bg-brand-600 text-white' : 'text-stone-600 hover:bg-stone-100'"
                    :aria-current="p === meta.current_page ? 'page' : undefined"
                    @click="go(p)"
                >
                    {{ p }}
                </button>
            </template>
            <span class="px-2 text-sm text-stone-600 sm:hidden">{{ $t('common.page', { page: meta.current_page, total: meta.last_page }) }}</span>
            <button type="button" class="btn-outline btn-sm" :disabled="meta.current_page >= meta.last_page" :aria-label="$t('common.next')" @click="go(meta.current_page + 1)">
                <span class="hidden sm:inline">{{ $t('common.next') }}</span> <AppIcon name="chevron-right" :size="16" />
            </button>
        </div>
    </nav>
</template>
