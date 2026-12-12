<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatDate, formatMoney } from '@/utils/format';

/**
 * Single-series daily revenue bar chart: one hue, no legend, recessive grid,
 * hover tooltip per bar, and a screen-reader table fallback.
 */
const props = defineProps({ points: { type: Array, default: () => [] } }); // [{date, revenue, orders}]
const { locale } = useI18n();

const W = 640;
const H = 220;
const PAD = { top: 12, right: 8, bottom: 26, left: 48 };
const hover = ref(null);

const max = computed(() => {
    const m = Math.max(...props.points.map((p) => p.revenue), 0);
    if (m === 0) return 100;
    const step = 10 ** Math.floor(Math.log10(m));
    return Math.ceil(m / step) * step;
});
const ticks = computed(() => [0, 0.5, 1].map((f) => Math.round(max.value * f)));
const plotW = W - PAD.left - PAD.right;
const plotH = H - PAD.top - PAD.bottom;
const slot = computed(() => plotW / Math.max(1, props.points.length));
const barW = computed(() => Math.max(4, slot.value - 6));
const y = (v) => PAD.top + plotH - (v / max.value) * plotH;

const bars = computed(() => props.points.map((p, i) => {
    const h = Math.max(p.revenue > 0 ? 2 : 0, (p.revenue / max.value) * plotH);
    const x = PAD.left + i * slot.value + (slot.value - barW.value) / 2;
    return { ...p, x, h, top: PAD.top + plotH - h, i };
}));

/** Path with 4px rounded top corners, square at the baseline. */
function barPath(b) {
    const r = Math.min(4, b.h, barW.value / 2);
    const x0 = b.x, x1 = b.x + barW.value, yb = b.top + b.h, yt = b.top;
    return `M${x0},${yb}V${yt + r}Q${x0},${yt} ${x0 + r},${yt}H${x1 - r}Q${x1},${yt} ${x1},${yt + r}V${yb}Z`;
}
const short = (d) => new Date(d).getDate();
</script>

<template>
    <div class="relative">
        <svg :viewBox="`0 0 ${W} ${H}`" class="h-auto w-full" role="img" aria-hidden="true" @mouseleave="hover = null">
            <g class="text-[10px]" fill="#78716c">
                <template v-for="t in ticks" :key="t">
                    <line :x1="PAD.left" :x2="W - PAD.right" :y1="y(t)" :y2="y(t)" stroke="#e7e5e4" stroke-width="1" />
                    <text :x="PAD.left - 6" :y="y(t) + 3" text-anchor="end">{{ t >= 1000 ? `₹${(t / 1000).toFixed(t % 1000 ? 1 : 0)}k` : `₹${t}` }}</text>
                </template>
                <text v-for="b in bars" :key="`l${b.i}`" :x="b.x + barW / 2" :y="H - 8" text-anchor="middle" :class="{ 'font-semibold': hover === b.i }">
                    {{ b.i % 2 === 0 || bars.length <= 8 ? short(b.date) : '' }}
                </text>
            </g>
            <g>
                <path v-for="b in bars" :key="b.i" :d="barPath(b)" fill="#b8174e" :opacity="hover === null || hover === b.i ? 1 : 0.45" />
                <!-- generous hit targets -->
                <rect v-for="b in bars" :key="`h${b.i}`" :x="PAD.left + b.i * slot" :y="PAD.top" :width="slot" :height="plotH" fill="transparent" @mouseenter="hover = b.i" />
            </g>
        </svg>
        <div
            v-if="hover !== null"
            class="pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-lg bg-ink px-3 py-2 text-xs whitespace-nowrap text-white shadow-lg"
            :style="{ left: `${((bars[hover].x + barW / 2) / W) * 100}%` }"
        >
            <p class="font-semibold">{{ formatDate(bars[hover].date, locale) }}</p>
            <p>{{ formatMoney(bars[hover].revenue) }} · {{ bars[hover].orders }} {{ $t('admin.orders').toLowerCase() }}</p>
        </div>
        <table class="sr-only">
            <tr v-for="p in points" :key="p.date"><td>{{ p.date }}</td><td>{{ p.revenue }}</td><td>{{ p.orders }}</td></tr>
        </table>
    </div>
</template>
