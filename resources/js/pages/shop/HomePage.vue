<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import StarRating from '@/components/ui/StarRating.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import HeroCarousel from '@/components/shop/HeroCarousel.vue';
import { catalogApi } from '@/api/services';
import { useSettings } from '@/stores/settings';
import { useLocaleText } from '@/composables/useLocaleText';
import { paletteFor } from '@/utils/format';

const { tm, rt } = useI18n();
const { tr } = useLocaleText();
const settings = useSettings();
const data = ref(null);
const failed = ref(false);

const whyIcons = ['bowl', 'users', 'leaf', 'cash'];

onMounted(async () => {
    try {
        data.value = await catalogApi.home();
    } catch {
        failed.value = true;
    }
});
</script>

<template>
    <HeroCarousel />

    <!-- Categories -->
    <section id="categories" class="container-page scroll-mt-24 py-14">
        <h2 class="section-title mb-6">{{ $t('home.categories') }}</h2>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            <RouterLink
                v-for="cat in settings.categories"
                :key="cat.id"
                :to="{ name: 'shop', query: { category: cat.slug } }"
                class="group rounded-2xl p-5 transition hover:-translate-y-0.5 hover:shadow-md"
                :style="{ backgroundColor: paletteFor(cat.slug)[0], color: paletteFor(cat.slug)[1] }"
            >
                <p class="font-semibold">{{ tr(cat.name) }}</p>
                <p class="mt-1 text-xs opacity-80">{{ $t('home.products', { count: cat.products_count }) }}</p>
                <AppIcon name="arrow-right" :size="18" class="mt-4 transition group-hover:translate-x-1" />
            </RouterLink>
        </div>
    </section>

    <!-- Featured -->
    <section class="container-page pb-6">
        <div class="mb-6 flex items-end justify-between gap-4">
            <div>
                <h2 class="section-title">{{ $t('home.featured') }}</h2>
                <p class="mt-1 text-stone-500">{{ $t('home.featuredSub') }}</p>
            </div>
            <RouterLink :to="{ name: 'shop' }" class="text-sm font-semibold text-brand-600 hover:underline">{{ $t('common.viewAll') }} →</RouterLink>
        </div>
        <LoadingSpinner v-if="!data && !failed" block />
        <p v-else-if="failed" class="text-stone-500">{{ $t('common.error') }}</p>
        <div v-else class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
            <ProductCard v-for="p in data.featured" :key="p.id" :product="p" />
        </div>
    </section>

    <!-- Why us -->
    <section class="container-page py-14">
        <div class="rounded-3xl bg-white p-8 shadow-sm sm:p-12">
            <h2 class="section-title text-center">{{ $t('home.whyUs') }}</h2>
            <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="(item, i) in tm('home.why')" :key="i" class="text-center">
                    <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-leaf-50 text-leaf-600"><AppIcon :name="whyIcons[i]" :size="26" /></div>
                    <h3 class="mt-4 font-semibold">{{ rt(item.title) }}</h3>
                    <p class="mt-1 text-sm text-stone-500">{{ rt(item.text) }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section v-if="data?.testimonials?.length" class="container-page pb-6">
        <h2 class="section-title mb-6">{{ $t('home.testimonials') }}</h2>
        <div class="grid gap-4 md:grid-cols-3">
            <figure v-for="r in data.testimonials" :key="r.id" class="card p-6">
                <StarRating :value="r.rating" />
                <blockquote class="mt-3 text-stone-700">“{{ r.comment }}”</blockquote>
                <figcaption class="mt-4 text-sm">
                    <span class="font-semibold">{{ r.author }}</span>
                    <RouterLink v-if="r.product" :to="{ name: 'product', params: { slug: r.product.slug } }" class="block text-xs text-plum-600 hover:underline">{{ tr(r.product.name) }}</RouterLink>
                </figcaption>
            </figure>
        </div>
    </section>

    <!-- CTA -->
    <section class="container-page pt-14">
        <div class="flex flex-col items-center justify-between gap-6 rounded-3xl bg-gradient-to-r from-brand-600 to-plum-600 px-8 py-10 text-white md:flex-row">
            <div>
                <h2 class="text-2xl font-bold">{{ $t('home.ctaTitle') }}</h2>
                <p class="mt-2 text-white/85">{{ $t('home.ctaText') }}</p>
            </div>
            <RouterLink :to="{ name: 'product', params: { slug: 'multi-mix-health-mix' } }" class="btn shrink-0 bg-white px-6 py-3 text-brand-700 hover:bg-brand-50">{{ $t('home.shopNow') }}</RouterLink>
        </div>
    </section>
</template>
