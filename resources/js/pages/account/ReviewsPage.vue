<script setup>
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import StarRating from '@/components/ui/StarRating.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import { reviewApi } from '@/api/services';
import { useLocaleText } from '@/composables/useLocaleText';
import { formatDate } from '@/utils/format';

const { locale } = useI18n();
const { tr } = useLocaleText();
const reviews = ref(null);
const meta = ref(null);
const page = ref(1);

watch(page, async () => {
    reviews.value = null;
    const res = await reviewApi.mine(page.value);
    reviews.value = res.data;
    meta.value = res.meta;
}, { immediate: true });
</script>

<template>
    <div>
        <h1 class="mb-5 text-2xl font-bold">{{ $t('account.reviews') }}</h1>
        <LoadingSpinner v-if="!reviews" block />
        <EmptyState v-else-if="!reviews.length" icon="star" :title="$t('account.noReviews')" />
        <div v-else class="space-y-3">
            <article v-for="r in reviews" :key="r.id" class="card p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <RouterLink :to="{ name: 'product', params: { slug: r.product.slug }, hash: '#reviews' }" class="font-semibold hover:text-brand-600">{{ tr(r.product.name) }}</RouterLink>
                    <time class="text-xs text-stone-400">{{ formatDate(r.created_at, locale) }}</time>
                </div>
                <StarRating :value="r.rating" class="mt-2" />
                <p v-if="r.title" class="mt-2 font-medium">{{ r.title }}</p>
                <p v-if="r.comment" class="mt-1 text-stone-600">{{ r.comment }}</p>
            </article>
            <PaginationBar :meta="meta" @change="(p) => (page = p)" />
        </div>
    </div>
</template>
