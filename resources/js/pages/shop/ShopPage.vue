<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import { catalogApi } from '@/api/services';
import { useSettings } from '@/stores/settings';
import { useLocaleText } from '@/composables/useLocaleText';

const route = useRoute();
const router = useRouter();
const settings = useSettings();
const { tr } = useLocaleText();

const SORTS = ['featured', 'newest', 'price_asc', 'price_desc', 'rating', 'name'];
const products = ref([]);
const meta = ref(null);
const loading = ref(true);
const showFilters = ref(false);
const price = reactive({ min: route.query.min_price || '', max: route.query.max_price || '' });

const query = computed(() => route.query);
const activeCategory = computed(() => settings.categories.find((c) => c.slug === route.query.category));
const hasFilters = computed(() => ['search', 'category', 'min_price', 'max_price', 'rating'].some((k) => route.query[k]));

async function load() {
    loading.value = true;
    try {
        const res = await catalogApi.products({ ...route.query, per_page: 12 });
        products.value = res.data;
        meta.value = res.meta;
    } catch {
        products.value = [];
        meta.value = null;
    } finally {
        loading.value = false;
    }
}

/** Update URL query (source of truth for filters); resets to page 1. */
function setQuery(patch) {
    const next = { ...route.query, ...patch, page: patch.page ?? undefined };
    Object.keys(next).forEach((k) => (next[k] === '' || next[k] == null) && delete next[k]);
    router.push({ name: 'shop', query: next });
}

function applyPrice() {
    const min = Number(price.min);
    const max = Number(price.max);
    if (price.min && price.max && min > max) [price.min, price.max] = [price.max, price.min];
    setQuery({ min_price: price.min, max_price: price.max });
}

function clearAll() {
    price.min = price.max = '';
    router.push({ name: 'shop' });
}

watch(query, load, { immediate: true });
</script>

<template>
    <div class="container-page py-8">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="section-title">{{ activeCategory ? tr(activeCategory.name) : $t('shop.title') }}</h1>
                <p v-if="route.query.search" class="mt-1 text-stone-500">“{{ route.query.search }}”</p>
                <p v-if="meta" class="mt-1 text-sm text-stone-500">{{ $t('shop.results', meta.total) }}</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="btn-outline lg:hidden" @click="showFilters = !showFilters"><AppIcon name="filter" :size="16" /> {{ $t('shop.filters') }}</button>
                <label class="sr-only" for="sort">{{ $t('shop.sort') }}</label>
                <select id="sort" class="input w-auto" :value="route.query.sort || 'featured'" @change="setQuery({ sort: $event.target.value })">
                    <option v-for="s in SORTS" :key="s" :value="s">{{ $t(`shop.sorts.${s}`) }}</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[250px_minmax(0,1fr)]">
            <!-- Filters -->
            <aside class="space-y-6 lg:block" :class="showFilters ? 'block' : 'hidden'">
                <div class="card p-5">
                    <h3 class="mb-3 text-sm font-semibold">{{ $t('shop.category') }}</h3>
                    <ul class="space-y-1 text-sm">
                        <li>
                            <button type="button" class="w-full rounded-lg px-2 py-1.5 text-left hover:bg-stone-50" :class="{ 'bg-brand-50 font-semibold text-brand-700': !route.query.category }" @click="setQuery({ category: '' })">
                                {{ $t('shop.allCategories') }}
                            </button>
                        </li>
                        <li v-for="c in settings.categories" :key="c.id">
                            <button type="button" class="flex w-full justify-between rounded-lg px-2 py-1.5 text-left hover:bg-stone-50" :class="{ 'bg-brand-50 font-semibold text-brand-700': route.query.category === c.slug }" @click="setQuery({ category: c.slug })">
                                <span>{{ tr(c.name) }}</span><span class="text-stone-400">{{ c.products_count }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <form class="card p-5" @submit.prevent="applyPrice">
                    <h3 class="mb-3 text-sm font-semibold">{{ $t('shop.price') }}</h3>
                    <div class="flex items-center gap-2">
                        <input v-model="price.min" type="number" min="0" class="input" :placeholder="$t('shop.min')" :aria-label="$t('shop.min')" />
                        <span class="text-stone-400">–</span>
                        <input v-model="price.max" type="number" min="0" class="input" :placeholder="$t('shop.max')" :aria-label="$t('shop.max')" />
                    </div>
                    <button type="submit" class="btn-outline btn-sm mt-3 w-full">{{ $t('common.apply') }}</button>
                </form>

                <div class="card p-5">
                    <h3 class="mb-3 text-sm font-semibold">{{ $t('shop.rating') }}</h3>
                    <div class="space-y-1">
                        <button v-for="n in [4, 3]" :key="n" type="button" class="block w-full rounded-lg px-2 py-1.5 text-left text-sm hover:bg-stone-50" :class="{ 'bg-brand-50 font-semibold text-brand-700': String(route.query.rating) === String(n) }" @click="setQuery({ rating: String(route.query.rating) === String(n) ? '' : n })">
                            {{ $t('shop.andUp', { n }) }}
                        </button>
                    </div>
                </div>

                <button v-if="hasFilters" type="button" class="btn-ghost w-full" @click="clearAll">{{ $t('shop.clearFilters') }}</button>
            </aside>

            <!-- Results -->
            <div>
                <LoadingSpinner v-if="loading" block />
                <EmptyState v-else-if="!products.length" icon="search" :title="$t('common.noResults')">
                    <button v-if="hasFilters" type="button" class="btn-primary" @click="clearAll">{{ $t('shop.clearFilters') }}</button>
                </EmptyState>
                <template v-else>
                    <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                        <ProductCard v-for="p in products" :key="p.id" :product="p" />
                    </div>
                    <PaginationBar :meta="meta" @change="(page) => setQuery({ page })" />
                </template>
            </div>
        </div>
    </div>
</template>
