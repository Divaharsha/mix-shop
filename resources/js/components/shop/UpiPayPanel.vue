<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import { useToast } from '@/stores/toast';
import { downloadBlob } from '@/utils/download';
import { formatMoney } from '@/utils/format';

/**
 * "Scan & pay" panel shown at checkout when UPI is chosen: the store QR for the
 * exact amount, the UPI ID, an app deep link on phones, and the screenshot upload.
 */
const props = defineProps({
    details: { type: Object, required: true }, // from GET /checkout/upi
    errors: { type: Object, default: () => ({}) },
});
const proof = defineModel('proof', { default: null }); // File
const reference = defineModel('reference', { default: '' });

const { t } = useI18n();
const toast = useToast();
const MAX_BYTES = 5 * 1024 * 1024;
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const qrSrc = computed(() => props.details.qr_image_url || props.details.qr_svg);
const preview = ref(null);
const localError = ref('');

watch(proof, (file) => {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = file ? URL.createObjectURL(file) : null;
});
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value));

function onFile(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    localError.value = '';
    if (!TYPES.includes(file.type)) {
        localError.value = t('upi.proofType');
        return;
    }
    if (file.size > MAX_BYTES) {
        localError.value = t('upi.proofSize');
        return;
    }
    proof.value = file;
}

async function copyUpiId() {
    try {
        await navigator.clipboard.writeText(props.details.upi_id);
        toast.success(t('upi.copied'));
    } catch {
        toast.error(props.details.upi_id);
    }
}

/** Save the QR as a PNG so it can be opened from the gallery in any UPI app. */
async function downloadQr() {
    try {
        if (props.details.qr_image_url) {
            const blob = await (await fetch(props.details.qr_image_url)).blob();
            downloadBlob(blob, 'mathi-upi-qr.' + (blob.type.split('/')[1] || 'png'));
            return;
        }
        const img = new Image();
        img.src = props.details.qr_svg;
        await img.decode();
        const size = 720;
        const canvas = Object.assign(document.createElement('canvas'), { width: size, height: size });
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, size, size);
        ctx.drawImage(img, 0, 0, size, size);
        canvas.toBlob((blob) => downloadBlob(blob, `mathi-upi-${props.details.amount}.png`), 'image/png');
    } catch {
        toast.error(t('common.error'));
    }
}
</script>

<template>
    <div class="mt-4 rounded-2xl border border-plum-200 bg-gradient-to-br from-plum-50 to-cream p-4 sm:p-5">
        <div class="grid gap-5 sm:grid-cols-[200px_1fr]">
            <!-- QR -->
            <div class="text-center">
                <div class="mx-auto w-48 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-plum-100 sm:w-full">
                    <img :src="qrSrc" :alt="$t('upi.qrAlt', { name: details.payee_name })" class="aspect-square w-full object-contain" />
                </div>
                <button type="button" class="btn-ghost btn-sm mt-2 text-plum-700" @click="downloadQr"><AppIcon name="download" :size="14" /> {{ $t('upi.downloadQr') }}</button>
            </div>

            <!-- How to pay -->
            <div class="min-w-0">
                <p class="text-sm text-stone-600">{{ $t('upi.payExactly') }}</p>
                <p class="text-3xl font-bold text-brand-700">{{ formatMoney(details.amount) }}</p>
                <p class="mt-1 text-sm">
                    {{ $t('upi.to') }} <span class="font-semibold">{{ details.payee_name }}</span>
                </p>
                <div v-if="details.upi_id" class="mt-2 flex flex-wrap items-center gap-2">
                    <code class="rounded-lg bg-white px-2.5 py-1 font-mono text-sm ring-1 ring-stone-200">{{ details.upi_id }}</code>
                    <button type="button" class="btn-ghost btn-sm" @click="copyUpiId"><AppIcon name="clipboard" :size="14" /> {{ $t('upi.copyId') }}</button>
                </div>
                <a v-if="details.uri" :href="details.uri" class="btn-primary mt-3 w-full sm:hidden"><AppIcon name="phone" :size="16" /> {{ $t('upi.openApp', { amount: formatMoney(details.amount) }) }}</a>
                <ol class="mt-4 space-y-1.5 text-sm text-stone-700">
                    <li v-for="(step, i) in $tm('upi.steps')" :key="i" class="flex gap-2">
                        <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-plum-600 text-[11px] font-bold text-white">{{ i + 1 }}</span>
                        {{ $rt(step) }}
                    </li>
                </ol>
                <p class="mt-2 text-xs text-stone-500">GPay · PhonePe · Paytm · BHIM · {{ $t('upi.anyApp') }}</p>
            </div>
        </div>

        <!-- Screenshot upload -->
        <div class="mt-5 border-t border-plum-100 pt-5">
            <p class="label">{{ $t('upi.proof') }} <span class="text-red-600">*</span></p>
            <div v-if="proof" class="flex items-center gap-4 rounded-xl border border-leaf-200 bg-white p-3">
                <img :src="preview" alt="" class="h-20 w-14 rounded-lg object-cover object-top ring-1 ring-stone-200" />
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-1 text-sm font-semibold text-leaf-700"><AppIcon name="check-circle" :size="16" /> {{ $t('upi.proofAttached') }}</p>
                    <p class="truncate text-xs text-stone-500">{{ proof.name }}</p>
                </div>
                <label class="btn-outline btn-sm cursor-pointer">
                    {{ $t('upi.change') }}
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="onFile" />
                </label>
                <button type="button" class="btn-ghost btn-sm text-red-600" :aria-label="$t('common.delete')" @click="proof = null"><AppIcon name="trash" :size="14" /></button>
            </div>
            <label
                v-else
                class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed bg-white px-4 py-6 text-center transition hover:border-plum-400"
                :class="errors.payment_proof || localError ? 'border-red-300' : 'border-plum-200'"
            >
                <AppIcon name="upload" :size="26" class="text-plum-600" />
                <span class="font-semibold text-plum-700">{{ $t('upi.uploadProof') }}</span>
                <span class="text-xs text-stone-500">{{ $t('upi.proofHint') }}</span>
                <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="onFile" />
            </label>
            <p v-if="localError || errors.payment_proof" class="field-error">{{ localError || errors.payment_proof }}</p>

            <label for="upi-ref" class="label mt-4">{{ $t('upi.reference') }} <span class="font-normal text-stone-400">({{ $t('common.optional') }})</span></label>
            <input
                id="upi-ref"
                v-model.trim="reference"
                type="text"
                inputmode="numeric"
                maxlength="35"
                autocomplete="off"
                class="input font-mono"
                :class="{ 'border-red-400': errors.payment_reference }"
                :placeholder="$t('upi.referencePlaceholder')"
            />
            <p v-if="errors.payment_reference" class="field-error">{{ errors.payment_reference }}</p>
            <p v-else class="mt-1 text-xs text-stone-500">{{ $t('upi.referenceHint') }}</p>
        </div>
    </div>
</template>
