<script setup>
import { ref, watch } from 'vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import { wishlistApi } from '@/api/services';
import { useWishlist } from '@/stores/wishlist';

const wishlist = useWishlist();
const products = ref(null);
const meta = ref(null);
const page = ref(1);

async function load() {
    products.value = null;
    const res = await wishlistApi.list(page.value);
    products.value = res.data;
    meta.value = res.meta;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
watch(page, load, { immediate: true });

// Hide cards as soon as the heart is toggled off; step back if the page became empty.
watch(() => wishlist.ids, (ids) => {
    if (!products.value) return;
    products.value = products.value.filter((p) => ids.includes(p.id));
    if (!products.value.length && page.value > 1) page.value -= 1;
    else if (!products.value.length && meta.value?.last_page > 1) load();
});
</script>

<template>
    <div class="container-page py-8">
        <h1 class="section-title mb-6">{{ $t('wishlist.title') }}</h1>
        <LoadingSpinner v-if="!products" block />
        <EmptyState v-else-if="!products.length" icon="heart" :title="$t('wishlist.empty')" :text="$t('wishlist.emptyText')">
            <RouterLink :to="{ name: 'shop' }" class="btn-primary">{{ $t('cart.continue') }}</RouterLink>
        </EmptyState>
        <div v-else class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
            <ProductCard v-for="p in products" :key="p.id" :product="p" />
        </div>
        <PaginationBar v-if="products?.length" :meta="meta" @change="(p) => (page = p)" />
    </div>
</template>
