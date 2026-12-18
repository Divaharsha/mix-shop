<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import { useSettings } from '@/stores/settings';

/**
 * Promotional banner carousel (home page, and product details pages in `compact` form).
 * Slide 1 carries the brand slogan (always shown in Tamil), the others come from i18n
 * `home.hero.slides`. Autoplays unless the user prefers reduced motion; pauses on hover /
 * keyboard focus; supports arrows, dots, arrow keys and swipe.
 */
const props = defineProps({
    /** Shorter version for use inside another page: no page padding, sub-heading instead of <h1>. */
    compact: { type: Boolean, default: false },
});

const AUTOPLAY_MS = 6500;

const { tm, rt, locale } = useI18n();
const settings = useSettings();

const current = ref(0);
const paused = ref(false);
const slides = computed(() => [{ kind: 'quote' }, ...tm('home.hero.slides').map((s, i) => ({ kind: i === 0 ? 'range' : 'cod', ...s }))]);
const count = computed(() => slides.value.length);

const go = (i) => (current.value = (i + count.value) % count.value);
const next = () => go(current.value + 1);
const prev = () => go(current.value - 1);

let timer = null;
const reduceMotion = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
const start = () => {
    stop();
    if (!reduceMotion) timer = setInterval(() => !paused.value && next(), AUTOPLAY_MS);
};
const stop = () => timer && clearInterval(timer);
onMounted(start);
onBeforeUnmount(stop);

// restart the countdown after manual navigation so the slide doesn't jump right away
const navigate = (fn) => {
    fn();
    start();
};

let touchX = null;
const onTouchStart = (e) => (touchX = e.touches[0].clientX);
const onTouchEnd = (e) => {
    if (touchX === null) return;
    const dx = e.changedTouches[0].clientX - touchX;
    if (Math.abs(dx) > 50) navigate(dx < 0 ? next : prev);
    touchX = null;
};

// Default portrait: Wikimedia Commons photo of Nammalvar (CC BY-SA 3.0, credit shown on the slide),
// faded and colour-graded into the green slogan backdrop.
// An image uploaded in Admin → Settings replaces it. A PNG/WebP with a transparent background sits on the
// green backdrop like the default; an ordinary photo is faded into it instead.
const DEFAULT_PORTRAIT = {
    src: '/images/hero/nammalvar.jpg',
    cutout: false,
    credit: 'Photo: Voiceoftamil, CC BY-SA 3.0',
    source: 'https://commons.wikimedia.org/wiki/File:Nammalvar.G.jpg',
};
const portrait = computed(() =>
    settings.hero_image_url
        ? { src: settings.hero_image_url, cutout: /\.(png|webp)(\?|$)/i.test(settings.hero_image_url) }
        : DEFAULT_PORTRAIT,
);

// Size variants (home = full hero, compact = in-page promo)
const sizes = computed(() =>
    props.compact
        ? {
              slide: 'min-h-[440px]',
              quote: 'text-[1.8rem] sm:text-4xl lg:text-[2.7rem]',
              titleTa: 'text-[1.6rem] sm:text-3xl lg:text-[2.2rem]',
              titleEn: 'text-3xl sm:text-4xl lg:text-[2.8rem]',
              art: 'h-[240px] sm:h-[300px] lg:h-[360px]',
              pad: 'px-6 sm:px-12',
              bleed: '-mx-6 sm:-mx-12',
          }
        : {
              slide: 'min-h-[540px]',
              quote: 'text-[1.95rem] sm:text-5xl lg:text-[3.3rem]',
              titleTa: 'text-[1.7rem] sm:text-4xl lg:text-[2.6rem]',
              titleEn: 'text-4xl sm:text-5xl lg:text-[3.4rem]',
              art: 'h-[260px] sm:h-[340px] lg:h-[440px]',
              // full-width band, copy lined up with the page container (max-w-7xl)
              pad: 'px-4 sm:px-6 lg:pr-8 lg:pl-[max(2rem,calc((100%_-_80rem)/2_+_2rem))]',
              bleed: '-mx-4 sm:-mx-6',
          },
);
</script>

<template>
    <section
        :aria-label="$t('home.hero.label')"
        aria-roledescription="carousel"
        @mouseenter="paused = true"
        @mouseleave="paused = false"
        @focusin="paused = true"
        @focusout="paused = false"
        @keydown.left="navigate(prev)"
        @keydown.right="navigate(next)"
    >
        <div class="hero-bg relative overflow-hidden text-white" :class="compact ? 'rounded-[28px] shadow-xl' : 'w-full'" @touchstart.passive="onTouchStart" @touchend="onTouchEnd">
            <Transition name="hero-fade">
                <div v-if="slides[current].kind === 'quote'" class="hero-green pointer-events-none absolute inset-0" aria-hidden="true" />
            </Transition>
            <!-- slides 2 & 3: farm fields (green millet & paddy / golden harvest), darkened behind the text -->
            <Transition name="hero-fade">
                <div
                    v-if="slides[current].kind !== 'quote'"
                    :key="slides[current].kind"
                    class="hero-field pointer-events-none absolute inset-0"
                    :class="`hero-field--${slides[current].kind}`"
                    aria-hidden="true"
                />
            </Transition>
            <div class="hero-texture pointer-events-none absolute inset-0" aria-hidden="true" />

            <Transition name="hero" mode="out-in">
                <div :key="current" :class="[sizes.slide, sizes.pad]" class="relative grid items-center gap-6 pt-10 pb-24 lg:grid-cols-[1.1fr_1fr] lg:pb-20">
                    <!-- copy -->
                    <div class="hero-copy relative z-10 max-w-2xl">
                        <template v-if="slides[current].kind === 'quote'">
                            <span class="hero-pill"><AppIcon name="leaf" :size="15" /> {{ $t('home.hero.quoteBadge') }}</span>
                            <component :is="compact ? 'h2' : 'h1'" class="font-tamil mt-6 leading-[1.35] font-extrabold" :class="sizes.quote" lang="ta">
                                <span class="whitespace-nowrap">உழவே துணை –</span><br />
                                <span class="hero-highlight whitespace-nowrap">உணவே மருந்து</span>
                            </component>
                            <p class="font-tamil mt-6 text-xl font-bold text-turmeric-100 sm:text-2xl" lang="ta">நஞ்சில்லா உணவு!!! அதுவே நம் கனவு!!!</p>
                            <p class="mt-4 max-w-xl text-base text-white/85 sm:text-lg">{{ $t('home.hero.quoteMeaning') }}</p>
                        </template>
                        <template v-else>
                            <span class="hero-pill"><AppIcon :name="slides[current].kind === 'cod' ? 'truck' : 'leaf'" :size="15" /> {{ rt(slides[current].badge) }}</span>
                            <h2
                                class="mt-6 font-extrabold"
                                :class="locale === 'ta' ? ['font-tamil leading-[1.4]', sizes.titleTa] : ['leading-[1.15]', sizes.titleEn]"
                            >
                                {{ rt(slides[current].title) }}
                                <span class="hero-highlight">{{ rt(slides[current].highlight) }}</span>
                            </h2>
                            <p class="mt-6 max-w-xl text-base text-white/85 sm:text-lg">{{ rt(!settings.shipping_fees_enabled && slides[current].textNoFee ? slides[current].textNoFee : slides[current].text, { amount: settings.free_shipping_threshold }) }}</p>
                        </template>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <RouterLink :to="{ name: 'shop' }" class="hero-btn bg-turmeric-400 text-ink shadow-lg shadow-black/25 hover:bg-turmeric-500">
                                {{ $t('home.shopNow') }} <AppIcon name="arrow-right" :size="18" />
                            </RouterLink>
                            <RouterLink :to="{ name: 'home', hash: '#categories' }" class="hero-btn border border-white/50 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">{{ $t('home.hero.explore') }}</RouterLink>
                        </div>
                    </div>

                    <!-- visual: Nammalvar portrait bleeding off the right edge on the slogan slide -->
                    <div
                        v-if="slides[current].kind === 'quote' && portrait.cutout"
                        class="hero-art relative -mb-24 flex h-[320px] justify-center sm:h-[400px] lg:absolute lg:inset-y-0 lg:right-[4%] lg:m-0 lg:h-auto lg:w-[min(46%,640px)] lg:justify-end"
                    >
                        <img :src="portrait.src" alt="நம்மாழ்வார் — Nammalvar" class="hero-cutout h-full w-auto max-w-none object-contain object-bottom lg:pt-6" />
                    </div>
                    <div
                        v-else-if="slides[current].kind === 'quote'"
                        class="hero-art hero-portrait relative -mb-24 h-[300px] sm:h-[380px] lg:absolute lg:inset-y-0 lg:right-0 lg:m-0 lg:h-auto lg:w-[min(58%,880px)]"
                        :class="sizes.bleed"
                    >
                        <img :src="portrait.src" alt="நம்மாழ்வார் — Nammalvar" class="hero-photo h-full w-full object-cover object-[38%_30%]" />
                    </div>

                    <div v-else :class="sizes.art" class="hero-art relative mx-auto flex w-full max-w-[520px] items-end justify-center" aria-hidden="true">
                        <div class="absolute inset-x-6 bottom-6 top-10 rounded-full bg-turmeric-400/25 blur-3xl" />
                        <template v-if="slides[current].kind === 'range'">
                            <img src="/images/hero/pouch-karuppu-kavuni-kanji-mix.png" alt="" class="absolute bottom-6 left-[2%] w-[38%] -rotate-[9deg] drop-shadow-2xl" />
                            <img src="/images/hero/pouch-thinai-pongal-mix.png" alt="" class="absolute bottom-6 right-[2%] w-[38%] rotate-[9deg] drop-shadow-2xl" />
                            <img src="/images/hero/pouch-multi-mix-health-mix.png" alt="" class="relative z-10 mb-2 w-[44%] drop-shadow-2xl" />
                        </template>

                        <template v-else>
                            <img src="/images/hero/pouch-multi-mix-health-mix.png" alt="" class="absolute bottom-8 left-[6%] w-[42%] -rotate-3 drop-shadow-2xl" />
                            <img src="/images/hero/bowl.png" alt="" class="absolute right-0 bottom-2 w-[62%] drop-shadow-2xl" />
                            <div class="absolute top-4 right-6 grid h-28 w-28 rotate-12 place-items-center rounded-full bg-turmeric-400 text-center text-ink shadow-xl ring-4 ring-white/70">
                                <div class="px-3">
                                    <AppIcon name="cash" :size="26" class="mx-auto" />
                                    <p class="mt-1 text-[11px] leading-tight font-extrabold uppercase">{{ rt(slides[current].badge) }}</p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </Transition>

            <!-- licence credit for the default Commons photo (CC BY-SA requires attribution) -->
            <!-- kept out of the picture: a small (i) that reveals the credit on hover / focus / tap -->
            <div v-if="slides[current].kind === 'quote' && portrait.credit" class="group absolute right-3 bottom-3 z-20 flex items-center gap-2">
                <a
                    :href="portrait.source"
                    target="_blank"
                    rel="noopener"
                    class="pointer-events-none rounded-full bg-black/55 px-2.5 py-1 text-[11px] text-white opacity-0 transition group-focus-within:pointer-events-auto group-focus-within:opacity-100 group-hover:pointer-events-auto group-hover:opacity-100"
                >{{ portrait.credit }}</a>
                <button
                    type="button"
                    class="grid h-6 w-6 place-items-center rounded-full bg-black/25 text-white/70 hover:text-white focus-visible:outline-2 focus-visible:outline-turmeric-400"
                    :aria-label="portrait.credit"
                >
                    <AppIcon name="info" :size="14" />
                </button>
            </div>

            <!-- controls -->
            <div class="absolute inset-x-0 bottom-6 z-20 flex items-center justify-center gap-4">
                <button type="button" class="hero-arrow" :aria-label="$t('home.hero.prev')" @click="navigate(prev)"><AppIcon name="chevron-left" :size="20" /></button>
                <div class="flex items-center gap-2">
                    <button
                        v-for="(_, i) in slides"
                        :key="i"
                        type="button"
                        class="h-2.5 rounded-full transition-all"
                        :class="i === current ? 'w-9 bg-white' : 'w-2.5 bg-white/45 hover:bg-white/70'"
                        :aria-label="$t('home.hero.goTo', { n: i + 1 })"
                        :aria-current="i === current ? 'true' : undefined"
                        @click="navigate(() => go(i))"
                    />
                </div>
                <button type="button" class="hero-arrow" :aria-label="$t('home.hero.next')" @click="navigate(next)"><AppIcon name="chevron-right" :size="20" /></button>
            </div>
        </div>
    </section>
</template>

<style scoped>
.hero-bg {
    background:
        /* brand palette: deep plum on the text side glowing into Mathi crimson */
        linear-gradient(90deg, rgba(36, 16, 52, 0.95) 0%, rgba(36, 16, 52, 0.6) 32%, rgba(36, 16, 52, 0) 62%),
        radial-gradient(ellipse 70% 95% at 74% 42%, #d81b5c 0%, #b8174e 22%, #7a1f5c 50%, #4a2468 75%, #2c1640 100%);
}
/* photo fades into the banner: from the left on desktop, from the top on mobile */
.hero-portrait {
    -webkit-mask-image: linear-gradient(to bottom, transparent 0%, #000 28%);
    mask-image: linear-gradient(to bottom, transparent 0%, #000 28%);
}
/* warm, slightly earthy grade so the photo's field and sky sit in the green banner */
.hero-photo {
    filter: saturate(1.08) contrast(1.04) sepia(0.12);
}
.hero-portrait::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: 1;
    /* pale sky → soft leaf green; field deepened to match the backdrop */
    background:
        linear-gradient(to bottom, rgba(110, 150, 50, 0.55) 0%, rgba(110, 150, 50, 0.25) 35%, transparent 55%),
        linear-gradient(to top, rgba(60, 90, 20, 0.35), transparent 50%);
    mix-blend-mode: multiply;
    pointer-events: none;
}
.hero-portrait::after {
    content: '';
    position: absolute;
    inset: 0;
    z-index: 2;
    background: linear-gradient(to top, rgba(30, 44, 14, 0.6), transparent 38%);
    pointer-events: none;
}
/* slogan slide: earthy painted-canvas green (dark soil on the text side, leaf green behind the portrait) */
.hero-green {
    background:
        repeating-linear-gradient(90deg, rgba(0, 0, 0, 0.05) 0 2px, transparent 2px 7px, rgba(255, 255, 255, 0.03) 7px 8px, transparent 8px 13px),
        radial-gradient(ellipse 45% 70% at 76% 45%, rgba(132, 176, 52, 0.55), transparent 70%),
        linear-gradient(90deg, #22200f 0%, #2b3412 28%, #3f5a17 52%, #557a1f 75%, #4c6e1b 100%);
}
/* field scenes (original artwork in /images/hero/field-*.svg); the shade keeps the white copy readable:
   copy sits on top on mobile, on the left from lg up */
.hero-field {
    background-position: center;
    background-size: cover;
    background-repeat: no-repeat;
}
.hero-field--range {
    background-image: linear-gradient(to bottom, rgba(18, 36, 8, 0.85) 0%, rgba(18, 36, 8, 0.7) 50%, rgba(18, 36, 8, 0.15) 80%), url('/images/hero/field-green.svg');
}
.hero-field--cod {
    background-image: linear-gradient(to bottom, rgba(44, 20, 30, 0.85) 0%, rgba(44, 20, 30, 0.68) 50%, rgba(44, 20, 30, 0.12) 80%), url('/images/hero/field-golden.svg');
}
@media (min-width: 1024px) {
    .hero-field--range {
        background-image: linear-gradient(90deg, rgba(18, 36, 8, 0.9) 0%, rgba(18, 36, 8, 0.65) 34%, rgba(18, 36, 8, 0.08) 64%), url('/images/hero/field-green.svg');
    }
    .hero-field--cod {
        background-image: linear-gradient(90deg, rgba(44, 20, 30, 0.9) 0%, rgba(44, 20, 30, 0.6) 34%, rgba(44, 20, 30, 0.05) 64%), url('/images/hero/field-golden.svg');
    }
}
.hero-cutout {
    filter: drop-shadow(0 18px 40px rgba(18, 28, 6, 0.45));
}
.hero-fade-enter-active,
.hero-fade-leave-active {
    transition: opacity 0.45s ease;
}
.hero-fade-enter-from,
.hero-fade-leave-to {
    opacity: 0;
}
@media (min-width: 1024px) {
    .hero-portrait {
        -webkit-mask-image: linear-gradient(to right, transparent 0%, rgba(0, 0, 0, 0.55) 16%, #000 36%), linear-gradient(to bottom, transparent 0%, #000 22%);
        -webkit-mask-composite: source-in;
        mask-image: linear-gradient(to right, transparent 0%, rgba(0, 0, 0, 0.55) 16%, #000 36%), linear-gradient(to bottom, transparent 0%, #000 22%);
        mask-composite: intersect;
    }
}
.hero-texture {
    opacity: 0.35;
    mix-blend-mode: overlay;
    background-image:
        repeating-linear-gradient(90deg, rgba(255, 255, 255, 0.05) 0 1px, transparent 1px 5px),
        url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='240' height='240'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.75' numOctaves='3' stitchTiles='stitch'/></filter><rect width='100%' height='100%' filter='url(%23n)' opacity='.9'/></svg>");
}
.hero-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    border-radius: 9999px;
    border: 1px solid rgba(242, 182, 48, 0.55);
    background: rgba(255, 255, 255, 0.1);
    padding: 0.4rem 0.95rem;
    font-size: 0.85rem;
    font-weight: 600;
}
.hero-highlight {
    position: relative;
    display: inline-block;
    color: #f6c445; /* turmeric */
    padding-bottom: 0.15em;
}
.hero-highlight::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: -0.05em;
    height: 0.22em;
    background: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 300 20' preserveAspectRatio='none'><path d='M3 15 Q 150 -2 297 9' stroke='%23f2b630' stroke-width='7' fill='none' stroke-linecap='round'/></svg>") no-repeat center / 100% 100%;
}
.hero-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    border-radius: 9999px;
    padding: 0.8rem 1.6rem;
    font-weight: 600;
    transition: background-color 0.15s, transform 0.15s;
}
.hero-btn:hover {
    transform: translateY(-1px);
}
.hero-btn:focus-visible,
.hero-arrow:focus-visible {
    outline: 3px solid #f2b630;
    outline-offset: 2px;
}
.hero-arrow {
    display: grid;
    place-items: center;
    height: 2.5rem;
    width: 2.5rem;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.12);
    transition: background-color 0.15s;
}
.hero-arrow:hover {
    background: rgba(255, 255, 255, 0.25);
}

/* slide transition: copy slides up, art floats in */
.hero-enter-active,
.hero-leave-active {
    transition: opacity 0.45s ease;
}
.hero-enter-active .hero-copy,
.hero-enter-active .hero-art {
    transition: transform 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.hero-enter-from,
.hero-leave-to {
    opacity: 0;
}
.hero-enter-from .hero-copy {
    transform: translateY(18px);
}
.hero-enter-from .hero-art {
    transform: translateX(30px) scale(0.97);
}
@media (prefers-reduced-motion: reduce) {
    .hero-enter-active,
    .hero-leave-active,
    .hero-enter-active .hero-copy,
    .hero-enter-active .hero-art {
        transition: none;
    }
}
</style>
