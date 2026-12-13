<script setup>
import { computed } from 'vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PolicyNav from '@/components/shop/PolicyNav.vue';
import { policyContent, TITLES, UPDATED } from '@/content/policies';
import { useStoreInfo } from '@/composables/useStoreInfo';

/** Shipping / Refund / Terms / Privacy — English only, whatever the site language. */
const props = defineProps({ page: { type: String, required: true } });
const info = useStoreInfo();

const sections = computed(() => policyContent(props.page, info.value));
</script>

<template>
    <div class="container-page py-10">
        <EmptyState v-if="!sections" icon="clipboard" :title="$t('notFound.title')" />
        <div v-else class="grid grid-cols-[minmax(0,1fr)] gap-8 lg:grid-cols-[240px_minmax(0,1fr)]">
            <PolicyNav :current="page" class="order-2 lg:order-1" />

            <article lang="en" class="order-1 card p-6 sm:p-10 lg:order-2">
                <h1 class="section-title">{{ TITLES[page] }}</h1>
                <p class="mt-2 text-sm text-stone-500">Last updated: {{ UPDATED }}</p>

                <section v-for="(s, i) in sections" :key="i" class="mt-8">
                    <h2 class="text-lg font-semibold text-ink">{{ s.h }}</h2>
                    <p v-for="(para, j) in s.p" :key="'p' + j" class="mt-2 leading-relaxed text-stone-700">{{ para }}</p>
                    <ul v-if="s.ul?.length" class="mt-3 space-y-2">
                        <li v-for="(item, j) in s.ul" :key="'u' + j" class="flex gap-2.5 leading-relaxed text-stone-700">
                            <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500" aria-hidden="true" />
                            <span>{{ item }}</span>
                        </li>
                    </ul>
                </section>

                <div class="mt-10 flex flex-col gap-3 rounded-2xl bg-plum-50 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-plum-800">Have a question about an order or this policy? We are happy to help.</p>
                    <RouterLink :to="{ name: 'contact' }" class="btn-primary btn-sm shrink-0">Contact Us</RouterLink>
                </div>
            </article>
        </div>
    </div>
</template>
