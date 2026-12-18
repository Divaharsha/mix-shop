<script setup>
import { computed, onMounted, ref } from 'vue';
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
// the home page shows a few bestsellers only; the button below them tells shoppers how many more there are
const totalProducts = computed(() => settings.categories.reduce((sum, c) => sum + (c.products_count || 0), 0));

const whyIcons = ['bowl', 'users', 'leaf', 'cash'];
const processIcons = ['sprout', 'sun', 'flame', 'package'];
// grain swatches for the "Why millets" cards (earthy tones from the brand palette)
const grainTones = ['bg-[#f3e3d3] text-[#7a4a24]', 'bg-[#efe9d8] text-[#6b5a2a]', 'bg-turmeric-100 text-[#8a5a00]', 'bg-leaf-50 text-leaf-700', 'bg-[#f1e6da] text-[#6e4b2f]', 'bg-plum-50 text-plum-800'];

onMounted(async () => {
    try {
        data.value = await catalogApi.home();
    } catch {
        failed.value = true;
    }
});
</script>

<template>
    <!-- Brand line, directly under the site header -->
    <section class="home-intro border-b border-leaf-200/70 text-leaf-900">
        <div class="container-page flex items-center justify-center gap-2.5 py-3 text-center text-sm font-medium sm:text-[15px]">
            <AppIcon name="wheat" :size="18" class="hidden shrink-0 text-leaf-600 sm:block" />
            <p>{{ $t('home.tagline') }}</p>
            <AppIcon name="wheat" :size="18" class="hidden shrink-0 -scale-x-100 text-leaf-600 sm:block" />
        </div>
    </section>

    <HeroCarousel />

    <!-- Promise strip -->
    <section class="border-b border-stone-200/70 bg-white">
        <ul class="container-page grid grid-cols-2 gap-x-4 gap-y-3 py-5 text-sm md:grid-cols-4">
            <li v-for="(p, i) in tm('home.promises')" :key="i" class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-leaf-50 text-leaf-600"><AppIcon :name="['leaf', 'wheat', 'users', 'shield'][i]" :size="18" /></span>
                <span class="font-medium text-stone-700">{{ rt(p) }}</span>
            </li>
        </ul>
    </section>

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

    <!-- Why millets -->
    <section class="millet-band py-16">
        <div class="container-page">
            <div class="mx-auto max-w-3xl text-center">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-leaf-100 px-3 py-1 text-xs font-semibold tracking-wide text-leaf-800 uppercase"><AppIcon name="wheat" :size="14" /> {{ $t('home.millets.badge') }}</span>
                <h2 class="section-title mt-4">{{ $t('home.millets.title') }}</h2>
                <p class="mt-3 text-stone-600">{{ $t('home.millets.text') }}</p>
            </div>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article v-for="(g, i) in tm('home.millets.items')" :key="i" class="flex gap-4 rounded-2xl border border-stone-200/80 bg-white/90 p-5 shadow-sm backdrop-blur-sm">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl" :class="grainTones[i % grainTones.length]"><AppIcon name="wheat" :size="28" /></span>
                    <div>
                        <h3 class="font-semibold">{{ rt(g.name) }} <span class="font-tamil text-sm font-medium text-stone-500" lang="ta">· {{ rt(g.ta) }}</span></h3>
                        <p class="mt-1 text-sm text-stone-600">{{ rt(g.text) }}</p>
                    </div>
                </article>
            </div>
            <p class="mt-6 text-center text-xs text-stone-500">{{ $t('home.millets.note') }}</p>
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
        <div v-if="data" class="mt-8 flex flex-col items-center gap-2 text-center">
            <RouterLink :to="{ name: 'shop' }" class="btn-primary gap-2 px-7 py-3 text-base shadow-md shadow-brand-600/20">
                <AppIcon name="grid" :size="18" />
                {{ totalProducts > data.featured.length ? $t('home.viewAllProducts', { count: totalProducts }) : $t('home.browseShop') }}
                <AppIcon name="arrow-right" :size="18" />
            </RouterLink>
            <p v-if="totalProducts > data.featured.length" class="text-sm text-stone-500">{{ $t('home.moreProducts', { count: totalProducts - data.featured.length }) }}</p>
        </div>
    </section>

    <!-- Farm to kitchen -->
    <section class="container-page pt-14">
        <div class="text-center">
            <h2 class="section-title">{{ $t('home.process.title') }}</h2>
            <p class="mt-2 text-stone-500">{{ $t('home.process.text') }}</p>
        </div>
        <ol class="relative mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            <li aria-hidden="true" class="absolute top-7 right-[12%] left-[12%] hidden border-t-2 border-dashed border-leaf-200 lg:block" />
            <li v-for="(step, i) in tm('home.process.steps')" :key="i" class="relative text-center">
                <span class="relative mx-auto grid h-14 w-14 place-items-center rounded-full bg-leaf-600 text-white shadow-md ring-8 ring-cream">
                    <AppIcon :name="processIcons[i]" :size="24" />
                </span>
                <p class="mt-3 text-xs font-semibold tracking-wider text-leaf-700 uppercase">{{ $t('home.process.step', { n: i + 1 }) }}</p>
                <h3 class="mt-1 font-semibold">{{ rt(step.title) }}</h3>
                <p class="mx-auto mt-1 max-w-[16rem] text-sm text-stone-500">{{ rt(step.text) }}</p>
            </li>
        </ol>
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

<style scoped>
.home-intro {
    background:
        url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='120' height='40' viewBox='0 0 120 40'><g fill='%235b8a3c' fill-opacity='.10'><ellipse cx='10' cy='12' rx='2.2' ry='3.4' transform='rotate(-25 10 12)'/><ellipse cx='48' cy='28' rx='2.2' ry='3.4' transform='rotate(30 48 28)'/><ellipse cx='86' cy='10' rx='2.2' ry='3.4' transform='rotate(-10 86 10)'/><ellipse cx='108' cy='30' rx='2.2' ry='3.4' transform='rotate(45 108 30)'/></g></svg>"),
        linear-gradient(90deg, #eef5e6, #f8f4e8 50%, #eef5e6);
}
.millet-band {
    background:
        radial-gradient(ellipse 60% 50% at 10% 0%, rgba(246, 196, 69, 0.18), transparent 70%),
        radial-gradient(ellipse 50% 60% at 95% 100%, rgba(91, 138, 60, 0.14), transparent 70%),
        #faf6ee;
}
</style>
