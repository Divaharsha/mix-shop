<script setup>
import { computed, ref } from 'vue';
import AppIcon from '@/components/ui/AppIcon.vue';
import StarRating from '@/components/ui/StarRating.vue';
import ProductImage from './ProductImage.vue';
import PriceTag from './PriceTag.vue';
import { useLocaleText } from '@/composables/useLocaleText';
import { useShopActions } from '@/composables/useShopActions';

const props = defineProps({ product: { type: Object, required: true } });
const { tr } = useLocaleText();
const { addToCart, toggleWishlist, busy, wishlist } = useShopActions();

const variants = computed(() => props.product.variants || []);
const selectedId = ref(variants.value.find((v) => v.in_stock)?.id ?? variants.value[0]?.id);
const selected = computed(() => variants.value.find((v) => v.id === selectedId.value));
const wished = computed(() => wishlist.has(props.product.id));
</script>

<template>
    <article class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="relative aspect-square overflow-hidden">
            <RouterLink :to="{ name: 'product', params: { slug: product.slug } }" class="block h-full">
                <ProductImage :src="product.image_url" :name="product.name" :category="product.category?.slug" />
            </RouterLink>
            <button
                type="button"
                class="absolute top-3 right-3 grid h-9 w-9 place-items-center rounded-full bg-white/90 shadow-sm transition hover:scale-105"
                :class="wished ? 'text-brand-600' : 'text-stone-500'"
                :aria-label="wished ? $t('product.wishlistRemove') : $t('product.wishlistAdd')"
                :aria-pressed="wished"
                @click="toggleWishlist(product)"
            >
                <AppIcon name="heart" :filled="wished" :size="18" />
            </button>
            <span v-if="!product.in_stock" class="absolute top-3 left-3 rounded-full bg-stone-800/80 px-2.5 py-1 text-xs font-medium text-white">
                {{ $t('product.outOfStock') }}
            </span>
        </div>

        <div class="flex flex-1 flex-col p-4">
            <p class="text-xs font-medium tracking-wide text-plum-600 uppercase">{{ tr(product.category?.name) }}</p>
            <RouterLink :to="{ name: 'product', params: { slug: product.slug } }" class="mt-1 font-semibold leading-snug [overflow-wrap:anywhere] hover:text-brand-600">
                {{ tr(product.name) }}
            </RouterLink>
            <div v-if="product.rating_count" class="mt-1.5 flex items-center gap-1.5 text-xs text-stone-500">
                <StarRating :value="product.avg_rating" :size="13" /> ({{ product.rating_count }})
            </div>

            <div class="mt-auto pt-3">
                <div v-if="variants.length > 1" class="mb-2 flex flex-wrap gap-1.5">
                    <button
                        v-for="v in variants"
                        :key="v.id"
                        type="button"
                        class="rounded-lg border px-2 py-0.5 text-xs"
                        :class="v.id === selectedId ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-stone-200 text-stone-600'"
                        @click="selectedId = v.id"
                    >
                        {{ v.label }}
                    </button>
                </div>
                <div class="flex items-end justify-between gap-2">
                    <div>
                        <PriceTag :price="selected?.price ?? product.price_from" :mrp="selected?.mrp" />
                        <p v-if="variants.length === 1" class="text-xs text-stone-500">{{ selected?.label }}</p>
                    </div>
                    <button
                        type="button"
                        class="btn-primary h-10 w-10 p-0"
                        :disabled="busy || !selected?.in_stock"
                        :aria-label="$t('product.addToCart')"
                        :title="$t('product.addToCart')"
                        @click="addToCart(product, selected)"
                    >
                        <AppIcon name="cart" :size="18" />
                    </button>
                </div>
            </div>
        </div>
    </article>
</template>
