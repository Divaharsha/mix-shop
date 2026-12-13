<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import StarRating from '@/components/ui/StarRating.vue';
import QuantityStepper from '@/components/ui/QuantityStepper.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import PriceTag from '@/components/shop/PriceTag.vue';
import HeroCarousel from '@/components/shop/HeroCarousel.vue';
import { catalogApi, reviewApi } from '@/api/services';
import { useLocaleText } from '@/composables/useLocaleText';
import { useShopActions } from '@/composables/useShopActions';
import { useForm } from '@/composables/useForm';
import { rules } from '@/utils/validators';
import { formatDate } from '@/utils/format';

const props = defineProps({ slug: { type: String, required: true } });
const router = useRouter();
const route = useRoute();
// Opened by scanning the QR sticker on a pack (/q/{code} adds ?ref=qr)
const fromQr = computed(() => route.query.ref === 'qr');
const { locale } = useI18n();
const { tr } = useLocaleText();
const { addToCart, toggleWishlist, busy, wishlist } = useShopActions();

const state = ref(null);
const notFound = ref(false);
const variantId = ref(null);
const qty = ref(1);
const tab = ref('ingredients');
const reviews = ref([]);
const reviewMeta = ref(null);
const showReviewForm = ref(false);

const product = computed(() => state.value?.data);
// Hidden / discontinued products are still shown (old packs) but can't be ordered.
const available = computed(() => state.value?.available !== false);
const variant = computed(() => product.value?.variants.find((v) => v.id === variantId.value));
const maxQty = computed(() => Math.min(20, variant.value?.stock ?? 20));
const wished = computed(() => product.value && wishlist.has(product.value.id));
const totalRatings = computed(() => Object.values(state.value?.rating_breakdown || {}).reduce((a, b) => a + b, 0));

const reviewForm = useForm({ rating: 0, title: '', comment: '' }, {
    rating: [(v) => (v >= 1 ? null : ['product.rateRequired'])],
    title: [rules.maxLength(120)],
    comment: [rules.minLength(5), rules.maxLength(1000)],
});

async function load() {
    state.value = null;
    notFound.value = false;
    try {
        state.value = await catalogApi.product(props.slug);
        const p = state.value.data;
        variantId.value = (p.variants.find((v) => v.in_stock) || p.variants[0])?.id;
        qty.value = 1;
        if (state.value.my_review) reviewForm.reset(state.value.my_review);
        loadReviews(1);
    } catch (e) {
        if (e.response?.status === 404) notFound.value = true;
    }
}

async function loadReviews(page) {
    const res = await catalogApi.reviews(props.slug, page);
    reviews.value = page === 1 ? res.data : [...reviews.value, ...res.data];
    reviewMeta.value = res.meta;
}

async function onAdd(buyNow = false) {
    const ok = await addToCart(product.value, variant.value, qty.value);
    if (ok && buyNow) router.push({ name: 'cart' });
}

async function submitReview() {
    const { ok } = await reviewForm.submit((data) => reviewApi.save(product.value.id, data));
    if (ok) {
        showReviewForm.value = false;
        load();
    }
}

watch(() => props.slug, load, { immediate: true });
watch(maxQty, (m) => { if (qty.value > m) qty.value = Math.max(1, m); });
</script>

<template>
    <div class="container-page py-8">
        <!-- Brand / promo carousel (same as the home page) shown first to attract shoppers.
             Kept outside the product block so it doesn't restart when switching products. -->
        <HeroCarousel compact class="mb-8" />

        <LoadingSpinner v-if="!state && !notFound" block />
        <EmptyState v-else-if="notFound" icon="search" :title="$t('product.notFound')">
            <RouterLink :to="{ name: 'shop' }" class="btn-primary">{{ $t('cart.continue') }}</RouterLink>
        </EmptyState>

        <template v-else>
            <!-- Welcome bar for shoppers who scanned the QR on a pack -->
            <div v-if="fromQr" class="mb-6 flex flex-col gap-4 rounded-2xl bg-gradient-to-r from-plum-700 to-brand-600 p-5 text-white shadow-md sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/15"><AppIcon name="qr" :size="22" /></span>
                    <div>
                        <p class="font-semibold">{{ $t('product.qrWelcomeTitle') }}</p>
                        <p class="text-sm text-white/85">{{ $t('product.qrWelcomeText') }}</p>
                    </div>
                </div>
                <RouterLink :to="{ name: 'shop' }" class="btn shrink-0 bg-turmeric-400 px-5 py-2.5 text-ink hover:bg-turmeric-500">
                    {{ $t('product.browseAll') }} <AppIcon name="arrow-right" :size="16" />
                </RouterLink>
            </div>

            <nav class="mb-5 text-sm text-stone-500" aria-label="breadcrumb">
                <RouterLink :to="{ name: 'home' }" class="hover:text-brand-600">{{ $t('nav.home') }}</RouterLink> /
                <RouterLink :to="{ name: 'shop', query: { category: product.category?.slug } }" class="hover:text-brand-600">{{ tr(product.category?.name) }}</RouterLink> /
                <span class="text-ink">{{ tr(product.name) }}</span>
            </nav>

            <div class="grid gap-8 lg:grid-cols-2 lg:gap-12">
                <div class="card aspect-square overflow-hidden">
                    <ProductImage :src="product.image_url" :name="product.name" :category="product.category?.slug" />
                </div>

                <div>
                    <p class="text-sm font-semibold tracking-wide text-plum-600 uppercase">{{ tr(product.category?.name) }}</p>
                    <h1 class="mt-1 text-3xl font-bold">{{ tr(product.name) }}</h1>
                    <p v-if="locale === 'en'" class="font-tamil mt-1 text-lg text-stone-500">{{ product.name.ta }}</p>

                    <a v-if="product.rating_count" href="#reviews" class="mt-3 inline-flex items-center gap-2 text-sm text-stone-600">
                        <StarRating :value="product.avg_rating" />
                        <span class="font-semibold">{{ product.avg_rating }}</span>
                        <span>({{ $t('product.ratingsCount', product.rating_count) }})</span>
                    </a>

                    <p class="mt-4 text-stone-600">{{ tr(product.short_description) }}</p>

                    <div v-if="!available" class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5">
                        <p class="flex items-center gap-2 font-semibold text-amber-900"><AppIcon name="info" :size="18" /> {{ $t('product.unavailableTitle') }}</p>
                        <p class="mt-1 text-sm text-amber-800">{{ $t('product.unavailableText') }}</p>
                        <RouterLink :to="{ name: 'shop' }" class="btn-primary mt-4">{{ $t('product.browseAll') }} <AppIcon name="arrow-right" :size="16" /></RouterLink>
                    </div>

                    <template v-else>
                    <div class="mt-6">
                        <PriceTag :price="variant?.price ?? product.price_from" :mrp="variant?.mrp" large />
                    </div>

                    <div v-if="product.variants.length" class="mt-6">
                        <p class="label">{{ $t('product.packSize') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="v in product.variants"
                                :key="v.id"
                                type="button"
                                class="rounded-xl border-2 px-4 py-2 text-sm font-semibold transition"
                                :class="[
                                    v.id === variantId ? 'border-brand-600 bg-brand-50 text-brand-700' : 'border-stone-200 hover:border-stone-300',
                                    !v.in_stock && 'opacity-50',
                                ]"
                                :aria-pressed="v.id === variantId"
                                @click="variantId = v.id"
                            >
                                {{ v.label }}
                            </button>
                        </div>
                    </div>

                    <p class="mt-4 text-sm font-medium" :class="variant?.in_stock ? 'text-leaf-600' : 'text-red-600'">
                        <template v-if="!variant?.in_stock">{{ $t('product.outOfStock') }}</template>
                        <template v-else-if="variant.stock !== null && variant.stock <= 10">{{ $t('product.onlyLeft', { count: variant.stock }) }}</template>
                        <template v-else>{{ $t('product.inStock') }}</template>
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <QuantityStepper v-model="qty" :max="Math.max(1, maxQty)" :disabled="!variant?.in_stock" />
                        <button type="button" class="btn-primary flex-1 py-3 sm:flex-none sm:px-8" :disabled="busy || !variant?.in_stock" @click="onAdd(false)">
                            <AppIcon name="cart" :size="18" /> {{ $t('product.addToCart') }}
                        </button>
                        <button type="button" class="btn-secondary flex-1 py-3 sm:flex-none sm:px-8" :disabled="busy || !variant?.in_stock" @click="onAdd(true)">
                            {{ $t('product.buyNow') }}
                        </button>
                        <button
                            type="button"
                            class="btn-outline h-12 w-12 p-0"
                            :class="{ '!border-brand-500 !text-brand-600': wished }"
                            :aria-label="wished ? $t('product.wishlistRemove') : $t('product.wishlistAdd')"
                            :aria-pressed="wished"
                            @click="toggleWishlist(product)"
                        >
                            <AppIcon name="heart" :filled="wished" />
                        </button>
                    </div>
                    </template>

                    <ul class="mt-6 grid gap-2 text-sm text-stone-600 sm:grid-cols-2">
                        <li class="flex items-center gap-2"><AppIcon name="cash" :size="18" class="text-leaf-600" /> {{ $t('footer.cod') }}</li>
                        <li class="flex items-center gap-2"><AppIcon name="users" :size="18" class="text-leaf-600" /> {{ $t('product.shgNote') }}</li>
                    </ul>

                    <!-- Tabs -->
                    <div class="mt-8">
                        <div class="flex gap-1 border-b border-stone-200" role="tablist">
                            <button
                                v-for="tb in ['ingredients', 'how_to_use', 'description']"
                                :key="tb"
                                type="button"
                                role="tab"
                                :aria-selected="tab === tb"
                                class="-mb-px border-b-2 px-4 py-2.5 text-sm font-semibold"
                                :class="tab === tb ? 'border-brand-600 text-brand-700' : 'border-transparent text-stone-500 hover:text-ink'"
                                @click="tab = tb"
                            >
                                {{ $t({ ingredients: 'product.ingredients', how_to_use: 'product.howToUse', description: 'product.description' }[tb]) }}
                            </button>
                        </div>
                        <div class="py-5 text-stone-700" role="tabpanel">
                            <ul v-if="tab === 'ingredients'" class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm sm:grid-cols-3">
                                <li v-for="(ing, i) in product.ingredients" :key="i" class="flex items-center gap-2">
                                    <span class="h-1.5 w-1.5 rounded-full bg-leaf-500" /> {{ tr(ing) }}
                                </li>
                            </ul>
                            <p v-else-if="tab === 'how_to_use'" class="leading-relaxed whitespace-pre-line">{{ tr(product.how_to_use) || $t('product.instructionsOnPack') }}</p>
                            <p v-else class="leading-relaxed whitespace-pre-line">{{ tr(product.description) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews -->
            <section id="reviews" class="mt-14 scroll-mt-32">
                <h2 class="section-title mb-6">{{ $t('product.reviews') }}</h2>
                <div class="grid grid-cols-[minmax(0,1fr)] gap-8 lg:grid-cols-[300px_minmax(0,1fr)]">
                    <div class="card h-fit p-6">
                        <p class="text-4xl font-bold">{{ product.avg_rating || '–' }}</p>
                        <StarRating :value="product.avg_rating" :size="20" class="mt-1" />
                        <p class="mt-1 text-sm text-stone-500">{{ $t('product.ratingsCount', product.rating_count) }}</p>
                        <div class="mt-4 space-y-1.5">
                            <div v-for="star in [5, 4, 3, 2, 1]" :key="star" class="flex items-center gap-2 text-xs">
                                <span class="w-6">{{ star }}★</span>
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-stone-100">
                                    <div class="h-full rounded-full bg-turmeric-400" :style="{ width: totalRatings ? `${(state.rating_breakdown[star] / totalRatings) * 100}%` : '0%' }" />
                                </div>
                                <span class="w-6 text-right text-stone-500">{{ state.rating_breakdown[star] }}</span>
                            </div>
                        </div>
                        <div class="mt-6 border-t border-stone-100 pt-5">
                            <button v-if="state.can_review" type="button" class="btn-primary w-full" @click="showReviewForm = !showReviewForm">
                                {{ state.my_review ? $t('product.editReview') : $t('product.writeReview') }}
                            </button>
                            <p v-else class="text-sm text-stone-500">{{ $t('product.reviewOnlyBuyers') }}</p>
                        </div>
                    </div>

                    <div>
                        <form v-if="showReviewForm" class="card mb-6 space-y-4 p-6" novalidate @submit.prevent="submitReview">
                            <div>
                                <p class="label">{{ $t('product.yourRating') }} <span class="text-brand-600">*</span></p>
                                <StarRating v-model="reviewForm.data.rating" interactive :size="28" />
                                <p v-if="reviewForm.errors.rating" class="field-error">{{ reviewForm.errors.rating }}</p>
                            </div>
                            <BaseInput v-model="reviewForm.data.title" :label="$t('product.reviewTitle')" :error="reviewForm.errors.title" maxlength="120" />
                            <BaseInput v-model="reviewForm.data.comment" textarea :rows="4" :label="$t('product.reviewComment')" :error="reviewForm.errors.comment" maxlength="1000" />
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn-outline" @click="showReviewForm = false">{{ $t('common.cancel') }}</button>
                                <button type="submit" class="btn-primary" :disabled="reviewForm.submitting">{{ $t('product.submitReview') }}</button>
                            </div>
                        </form>

                        <p v-if="!reviews.length" class="card p-6 text-stone-500">{{ $t('product.noReviews') }}</p>
                        <div v-else class="space-y-4">
                            <article v-for="r in reviews" :key="r.id" class="card p-5">
                                <div class="flex items-center justify-between gap-2">
                                    <StarRating :value="r.rating" />
                                    <time class="text-xs text-stone-400">{{ formatDate(r.created_at, locale) }}</time>
                                </div>
                                <h3 v-if="r.title" class="mt-2 font-semibold">{{ r.title }}</h3>
                                <p v-if="r.comment" class="mt-1 text-stone-700">{{ r.comment }}</p>
                                <p class="mt-3 text-xs font-medium text-stone-500">— {{ r.author }}</p>
                            </article>
                            <button v-if="reviewMeta && reviewMeta.current_page < reviewMeta.last_page" type="button" class="btn-outline w-full" @click="loadReviews(reviewMeta.current_page + 1)">
                                {{ $t('product.loadMore') }}
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <section v-if="state.related.length" class="mt-14">
                <h2 class="section-title mb-6">{{ $t('product.related') }}</h2>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <ProductCard v-for="p in state.related" :key="p.id" :product="p" />
                </div>
            </section>

            <!-- Always offer a way to the full catalogue -->
            <div class="mt-10 flex flex-col items-center gap-3 rounded-2xl bg-white p-6 text-center shadow-sm sm:flex-row sm:justify-between sm:text-left">
                <div>
                    <p class="font-semibold">{{ $t('product.exploreTitle') }}</p>
                    <p class="text-sm text-stone-500">{{ $t('product.exploreText') }}</p>
                </div>
                <RouterLink :to="{ name: 'shop' }" class="btn-primary shrink-0 px-6">{{ $t('product.browseAll') }} <AppIcon name="arrow-right" :size="16" /></RouterLink>
            </div>
        </template>
    </div>
</template>
