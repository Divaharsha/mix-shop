<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import { adminApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { downloadBlob } from '@/utils/download';
import { useToast } from '@/stores/toast';

/**
 * Admin card showing a product's unique QR code (its permanent /q/{token} link),
 * with PNG / SVG downloads and a printable sheet of pack stickers.
 */
const props = defineProps({
    product: { type: Object, required: true }, // { id, slug, name: {en, ta}, qr_url, qr_token, variants }
});

const { t } = useI18n();
const toast = useToast();
const previewUrl = ref(null);
const svgText = ref('');
const busy = ref('');
const copies = ref(12);
// Stickers must point at the live site; warn while APP_URL is still a local address.
const isLocalUrl = /\/\/(localhost|127\.|10\.|192\.168\.)/.test(props.product.qr_url);

onMounted(async () => {
    try {
        const blob = await adminApi.products.qr(props.product.id, 'svg');
        svgText.value = await blob.text();
        previewUrl.value = URL.createObjectURL(blob);
    } catch (e) {
        toast.error(errorMessage(e));
    }
});
onBeforeUnmount(() => previewUrl.value && URL.revokeObjectURL(previewUrl.value));

async function download(format) {
    busy.value = format;
    try {
        downloadBlob(await adminApi.products.qr(props.product.id, format), `mathi-qr-${props.product.slug}.${format}`);
    } catch (e) {
        toast.error(errorMessage(e));
    } finally {
        busy.value = '';
    }
}

async function copyLink() {
    try {
        await navigator.clipboard.writeText(props.product.qr_url);
        toast.success(t('qr.copied'));
    } catch {
        toast.error(props.product.qr_url);
    }
}

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

/** Opens a print-ready A4 sheet of stickers (≈ 4.5 × 6 cm each) and the browser print dialog. */
function printStickers() {
    const n = Math.min(60, Math.max(1, Number(copies.value) || 1));
    const qr = `data:image/svg+xml;base64,${btoa(unescape(encodeURIComponent(svgText.value)))}`;
    const logo = `${window.location.origin}/images/logo.png`;
    const p = props.product;
    const sticker = `
        <div class="sticker">
            <img class="logo" src="${logo}" alt="">
            <img class="qr" src="${qr}" alt="QR">
            <div class="ta">${esc(p.name?.ta)}</div>
            <div class="en">${esc(p.name?.en)}</div>
            <div class="scan">Scan for details · ஸ்கேன் செய்யுங்கள்</div>
            <div class="code">${esc(p.qr_url.replace(/^https?:\/\//, ''))}</div>
        </div>`;
    const html = `<!DOCTYPE html><html><head><meta charset="utf-8"><title>QR stickers — ${esc(p.name?.en)}</title>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600&family=Noto+Sans+Tamil:wght@700&display=swap" rel="stylesheet">
        <style>
            @page { size: A4; margin: 10mm; }
            * { box-sizing: border-box; margin: 0; }
            body { font-family: Poppins, sans-serif; color: #2b2230; }
            .sheet { display: grid; grid-template-columns: repeat(4, 45mm); gap: 4mm; justify-content: center; }
            .sticker { width: 45mm; height: 62mm; border: 0.3mm dashed #bbb; border-radius: 3mm; padding: 2.5mm; text-align: center;
                display: flex; flex-direction: column; align-items: center; break-inside: avoid; }
            .logo { height: 9mm; }
            .qr { width: 32mm; height: 32mm; margin-top: 1mm; }
            .ta { font-family: 'Noto Sans Tamil', sans-serif; font-weight: 700; font-size: 7.5pt; line-height: 1.25; margin-top: 1mm; }
            .en { font-size: 6pt; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #931540; }
            .scan { font-size: 5.5pt; color: #555; margin-top: auto; }
            .code { font-size: 5pt; color: #888; }
            @media screen { body { background: #f4f4f4; padding: 10mm; } .sheet { background: #fff; padding: 8mm; width: 210mm; margin: auto; } }
        </style></head>
        <body><div class="sheet">${sticker.repeat(n)}</div>
        <script>
            Promise.all([document.fonts.ready, ...[...document.images].map(i => i.decode().catch(() => {}))])
                .then(() => setTimeout(() => window.print(), 150));
        <\/script></body></html>`;
    const win = window.open('', '_blank');
    if (!win) {
        toast.error(t('qr.popupBlocked'));
        return;
    }
    win.document.write(html);
    win.document.close();
}
</script>

<template>
    <section class="card p-6">
        <div class="flex flex-col gap-6 sm:flex-row">
            <div class="grid h-44 w-44 shrink-0 place-items-center rounded-xl border border-stone-200 bg-white p-2">
                <img v-if="previewUrl" :src="previewUrl" :alt="$t('qr.title')" class="h-full w-full" />
                <LoadingSpinner v-else />
            </div>
            <div class="min-w-0 flex-1">
                <h2 class="flex items-center gap-2 font-semibold"><AppIcon name="qr" :size="18" /> {{ $t('qr.title') }}</h2>
                <p class="mt-1 text-sm text-stone-500">{{ $t('qr.hint') }}</p>

                <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg bg-stone-50 px-3 py-2 text-sm">
                    <code class="truncate font-mono text-plum-700">{{ product.qr_url }}</code>
                    <button type="button" class="btn-ghost btn-sm" :aria-label="$t('qr.copy')" @click="copyLink"><AppIcon name="clipboard" :size="14" /> {{ $t('qr.copy') }}</button>
                    <a :href="product.qr_url" target="_blank" rel="noopener" class="btn-ghost btn-sm"><AppIcon name="eye" :size="14" /> {{ $t('qr.test') }}</a>
                </div>

                <p v-if="isLocalUrl" class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    <AppIcon name="alert" :size="16" class="shrink-0" /> {{ $t('qr.localWarning') }}
                </p>

                <div class="mt-4 flex flex-wrap items-end gap-2">
                    <button type="button" class="btn-primary btn-sm" :disabled="!!busy" @click="download('png')">
                        <AppIcon name="download" :size="14" /> {{ busy === 'png' ? $t('common.loading') : $t('qr.downloadPng') }}
                    </button>
                    <button type="button" class="btn-outline btn-sm" :disabled="!!busy" @click="download('svg')">
                        <AppIcon name="download" :size="14" /> {{ busy === 'svg' ? $t('common.loading') : $t('qr.downloadSvg') }}
                    </button>
                    <div class="ml-auto flex items-end gap-2">
                        <label class="text-xs text-stone-500">
                            {{ $t('qr.copies') }}
                            <input v-model.number="copies" type="number" min="1" max="60" class="input mt-1 w-20 py-1.5" />
                        </label>
                        <button type="button" class="btn-secondary btn-sm" :disabled="!svgText" @click="printStickers"><AppIcon name="print" :size="14" /> {{ $t('qr.print') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
