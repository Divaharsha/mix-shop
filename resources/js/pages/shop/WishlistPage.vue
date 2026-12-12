<script setup>
import { onMounted, ref, watch } from 'vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import { wishlistApi } from '@/api/services';
import { useWishlist } from '@/stores/wishlist';

const wishlist = useWishlist();
const products = ref(null);

onMounted(async () => {
    products.value = (await wishlistApi.list()).data;
});
// Hide cards as soon as the heart is toggled off.
watch(() => wishlist.ids, (ids) => {
    if (products.value) products.value = products.value.filter((p) => ids.includes(p.id));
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
    </div>
</template>
