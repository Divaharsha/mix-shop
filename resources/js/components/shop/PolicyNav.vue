<script setup>
import AppIcon from '@/components/ui/AppIcon.vue';
import { POLICY_PAGES, TITLES } from '@/content/policies';

/** Side navigation shared by the policy pages and the contact page (English, like the policies). */
defineProps({ current: { type: String, default: '' } });

const ICONS = { shipping: 'truck', refund: 'cash', terms: 'clipboard', privacy: 'shield', contact: 'phone' };
const linkClass = (active) => [
    'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium',
    active ? 'bg-brand-50 text-brand-700' : 'text-stone-600 hover:bg-stone-50',
];
</script>

<template>
    <nav lang="en" class="card h-fit p-2 lg:sticky lg:top-32" aria-label="Policies">
        <RouterLink
            v-for="p in POLICY_PAGES"
            :key="p"
            :to="{ name: 'policy', params: { page: p } }"
            :class="linkClass(current === p)"
            :aria-current="current === p ? 'page' : undefined"
        >
            <AppIcon :name="ICONS[p]" :size="18" /> {{ TITLES[p] }}
        </RouterLink>
        <RouterLink :to="{ name: 'contact' }" :class="linkClass(current === 'contact')" :aria-current="current === 'contact' ? 'page' : undefined">
            <AppIcon :name="ICONS.contact" :size="18" /> Contact Us
        </RouterLink>
    </nav>
</template>
