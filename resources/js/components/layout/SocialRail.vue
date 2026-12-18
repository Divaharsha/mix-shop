<script setup>
import { computed } from 'vue';
import BrandIcon from '@/components/ui/BrandIcon.vue';
import { useContacts } from '@/composables/useContacts';

/** Floating social links on the right edge; only networks that have a link in Admin → Settings are shown. */
const { socials, whatsapp } = useContacts();
const items = computed(() => [
    ...socials.value.map((s) => ({ key: s.key, label: s.name, href: s.url })),
    ...(whatsapp.value ? [{ key: 'whatsapp', label: `WhatsApp ${whatsapp.value.label}`, href: whatsapp.value.href }] : []),
]);
</script>

<template>
    <nav v-if="items.length" class="fixed top-1/2 right-0 z-30 flex -translate-y-1/2 flex-col gap-1.5 print:hidden" :aria-label="$t('footer.followUs')">
        <a
            v-for="item in items"
            :key="item.key"
            :href="item.href"
            target="_blank"
            rel="noopener noreferrer"
            class="social-tab grid h-10 w-10 place-items-center rounded-l-xl border border-r-0 border-stone-200/80 bg-white/95 shadow-md backdrop-blur transition-all hover:w-14 hover:shadow-lg focus-visible:w-14 sm:h-12 sm:w-12 sm:hover:w-16 sm:focus-visible:w-16"
            :title="item.label"
            :aria-label="item.label"
        >
            <BrandIcon :name="item.key" :size="22" />
        </a>
    </nav>
</template>
