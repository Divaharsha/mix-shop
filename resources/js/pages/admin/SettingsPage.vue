<script setup>
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseToggle from '@/components/ui/BaseToggle.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import AppIcon from '@/components/ui/AppIcon.vue';
import { adminApi } from '@/api/services';
import { useForm } from '@/composables/useForm';
import { rules } from '@/utils/validators';
import { useSettings } from '@/stores/settings';
import { useToast } from '@/stores/toast';
import { useConfirm } from '@/stores/confirm';
import { errorMessage } from '@/api/http';

const { t } = useI18n();
const store = useSettings();
const toast = useToast();
const confirm = useConfirm();
const loading = ref(true);
const heroImageUrl = ref(null);
const heroBusy = ref(false);
const upiQrUrl = ref(null);
const upiQrBusy = ref(false);
/** How UPI is set up on the server (.env UPI_DRIVER + Razorpay keys). Read-only here; never contains secrets. */
const payments = ref({});
const manualUpi = computed(() => payments.value.upi_driver_setting === 'manual');
const upiState = computed(() => {
    const p = payments.value;
    if (p.upi_live === 'razorpay') return p.razorpay_test_mode ? 'razorpayTest' : 'razorpayLive';
    if (p.upi_live === 'manual') return 'manual';
    return 'soon';
});
const form = useForm(
    {
        store_name: '', store_phone: '', store_email: '', store_address: '', store_hours: '',
        store_phone_2: '', whatsapp_number: '',
        social_instagram: '', social_facebook: '', social_youtube: '', social_linkedin: '', social_x: '',
        shipping_fees_enabled: false, shipping_fee: 0, free_shipping_threshold: 0, cod_enabled: true, cod_max_order_value: 0, cod_areas: '',
        upi_id: '', upi_payee_name: '',
        legal_name: '', fssai_number: '', gstin: '', grievance_officer: '',
    },
    {
        store_name: [rules.required(), rules.maxLength(100)],
        store_phone: [rules.required(), rules.maxLength(30)],
        store_phone_2: [rules.maxLength(30)],
        whatsapp_number: [rules.pattern(/^\+?[\d\s-]{10,18}$/, 'admin.whatsappInvalid')],
        social_instagram: [rules.maxLength(255)],
        social_facebook: [rules.maxLength(255)],
        social_youtube: [rules.maxLength(255)],
        social_linkedin: [rules.maxLength(255)],
        social_x: [rules.maxLength(255)],
        store_email: [rules.required(), rules.email()],
        store_address: [rules.required(), rules.maxLength(300)],
        store_hours: [rules.maxLength(100)],
        shipping_fee: [rules.required(), rules.number(), rules.min(0)],
        free_shipping_threshold: [rules.required(), rules.number(), rules.min(0)],
        cod_max_order_value: [rules.required(), rules.number(), rules.min(0)],
        cod_areas: [rules.maxLength(2000)],
        upi_id: [
            (v) => (manualUpi.value && !String(v || '').trim() && !upiQrUrl.value ? ['upi.idRequired'] : null),
            rules.pattern(/^[A-Za-z0-9.\-_]{2,256}@[A-Za-z][A-Za-z0-9]{1,63}$/, 'upi.idInvalid'),
        ],
        upi_payee_name: [rules.maxLength(60)],
        legal_name: [rules.maxLength(150)],
        fssai_number: [rules.pattern(/^\d{14}$/, 'legal.fssaiInvalid')],
        gstin: [rules.pattern(/^\d{2}[A-Za-z]{5}\d{4}[A-Za-z][1-9A-Za-z][Zz][0-9A-Za-z]$/, 'legal.gstinInvalid')],
        grievance_officer: [rules.maxLength(100)],
    },
);

onMounted(async () => {
    const { data, payments: paymentStatus } = await adminApi.settings.get();
    payments.value = paymentStatus || {};
    heroImageUrl.value = data.hero_image_url;
    upiQrUrl.value = data.upi_qr_image_url;
    form.reset({ ...form.data, ...Object.fromEntries(Object.keys(form.data).map((k) => [k, data[k]])) });
    loading.value = false;
});

async function save() {
    const { ok, result } = await form.submit((d) => adminApi.settings.update(d));
    if (ok) store.$patch(result.data);
}

/** Home banner portrait (e.g. Nammalvar) shown beside the slogan. */
async function changeHeroImage(event) {
    const file = event?.target?.files?.[0];
    if (event) event.target.value = '';
    if (event && !file) return;
    if (!file && !(await confirm.ask(`${t('banner.remove')}?`))) return;
    if (file && file.size > 5 * 1024 * 1024) {
        toast.error(t('banner.hint'));
        return;
    }
    heroBusy.value = true;
    try {
        const res = file ? await adminApi.settings.uploadHeroImage(file) : await adminApi.settings.removeHeroImage();
        heroImageUrl.value = res.data.hero_image_url;
        store.$patch({ hero_image_url: res.data.hero_image_url });
        toast.success(res.message);
    } catch (e) {
        toast.error(errorMessage(e));
    } finally {
        heroBusy.value = false;
    }
}

/** The store's own UPI QR image (optional — otherwise a QR is generated from the UPI ID). */
async function changeUpiQr(event) {
    const file = event?.target?.files?.[0];
    if (event) event.target.value = '';
    if (event && !file) return;
    if (!file && !(await confirm.ask(`${t('upi.removeQr')}?`))) return;
    if (file && file.size > 3 * 1024 * 1024) {
        toast.error(t('upi.qrHint'));
        return;
    }
    upiQrBusy.value = true;
    try {
        const res = file ? await adminApi.settings.uploadUpiQr(file) : await adminApi.settings.removeUpiQr();
        upiQrUrl.value = res.data.upi_qr_image_url;
        toast.success(res.message);
    } catch (e) {
        toast.error(errorMessage(e));
    } finally {
        upiQrBusy.value = false;
    }
}
</script>

<template>
    <div class="max-w-3xl">
        <h1 class="mb-6 text-2xl font-bold">{{ $t('admin.settings') }}</h1>
        <LoadingSpinner v-if="loading" block />
        <form v-else class="space-y-6" novalidate @submit.prevent="save">
            <section class="card grid gap-4 p-6 sm:grid-cols-2">
                <h2 class="font-semibold sm:col-span-2">{{ $t('admin.store') }}</h2>
                <BaseInput v-model="form.data.store_name" :label="$t('admin.storeName')" :error="form.errors.store_name" required />
                <BaseInput v-model="form.data.store_phone" :label="$t('admin.storePhone')" :error="form.errors.store_phone" required />
                <BaseInput v-model="form.data.store_email" type="email" :label="$t('admin.storeEmail')" :error="form.errors.store_email" required />
                <BaseInput v-model="form.data.store_address" :label="$t('admin.storeAddress')" :error="form.errors.store_address" required />
            </section>

            <!-- Support numbers + social media (icons appear on the site only for filled-in links) -->
            <section class="card grid gap-4 p-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="font-semibold">{{ $t('admin.contactSocial') }}</h2>
                    <p class="mt-1 text-sm text-stone-500">{{ $t('admin.contactSocialHint') }}</p>
                </div>
                <BaseInput v-model="form.data.store_phone_2" :label="$t('admin.storePhone2')" placeholder="+91 98765 43210" :error="form.errors.store_phone_2" maxlength="30" />
                <BaseInput v-model="form.data.whatsapp_number" :label="$t('admin.whatsapp')" placeholder="98765 43210" inputmode="tel" :error="form.errors.whatsapp_number" maxlength="18" />
                <BaseInput v-model="form.data.social_instagram" label="Instagram" placeholder="https://instagram.com/yourpage" :error="form.errors.social_instagram" maxlength="255" />
                <BaseInput v-model="form.data.social_facebook" label="Facebook" placeholder="https://facebook.com/yourpage" :error="form.errors.social_facebook" maxlength="255" />
                <BaseInput v-model="form.data.social_youtube" label="YouTube" placeholder="https://youtube.com/@yourchannel" :error="form.errors.social_youtube" maxlength="255" />
                <BaseInput v-model="form.data.social_linkedin" label="LinkedIn" placeholder="https://linkedin.com/company/yourpage" :error="form.errors.social_linkedin" maxlength="255" />
                <BaseInput v-model="form.data.social_x" label="X (Twitter)" placeholder="https://x.com/yourhandle" :error="form.errors.social_x" maxlength="255" />
            </section>
            <section class="card grid gap-4 p-6 sm:grid-cols-2">
                <h2 class="font-semibold sm:col-span-2">{{ $t('admin.shippingSettings') }}</h2>
                <div class="sm:col-span-2">
                    <BaseToggle v-model="form.data.shipping_fees_enabled" :label="$t('admin.shippingFeesEnabled')" />
                    <p v-if="!form.data.shipping_fees_enabled" class="mt-2 flex gap-2 rounded-xl bg-turmeric-100 p-3 text-xs text-amber-900">
                        <AppIcon name="truck" :size="16" class="shrink-0" /> {{ $t('admin.shippingFeesOffHint') }}
                    </p>
                </div>
                <BaseInput v-model="form.data.shipping_fee" type="number" min="0" :label="$t('admin.shippingFee')" :error="form.errors.shipping_fee" required />
                <BaseInput v-model="form.data.free_shipping_threshold" type="number" min="0" :label="$t('admin.freeShippingThreshold')" :error="form.errors.free_shipping_threshold" required />
                <div class="flex items-center sm:col-span-2"><BaseToggle v-model="form.data.cod_enabled" :label="$t('admin.codEnabled')" /></div>
                <BaseInput v-model="form.data.cod_max_order_value" type="number" min="0" :label="$t('admin.codMax')" :error="form.errors.cod_max_order_value" required />
                <div class="sm:col-span-2">
                    <BaseInput v-model="form.data.cod_areas" textarea :rows="3" :label="$t('admin.codAreas')" :placeholder="$t('admin.codAreasPlaceholder')" :error="form.errors.cod_areas" maxlength="2000" />
                    <p class="mt-1 text-xs text-stone-500">{{ $t('admin.codAreasHint') }}</p>
                    <p v-if="form.data.cod_areas.trim() && !payments.upi_live" class="mt-2 flex gap-2 rounded-xl bg-orange-50 p-3 text-xs text-orange-900">
                        <AppIcon name="alert" :size="16" class="shrink-0" /> {{ $t('admin.codAreasNoUpi') }}
                    </p>
                </div>
            </section>

            <!-- UPI payments: mode comes from .env (UPI_DRIVER); shown read-only -->
            <section class="card space-y-3 p-6">
                <h2 class="font-semibold">{{ $t('upi.paymentsTitle') }}</h2>
                <div
                    class="flex gap-3 rounded-xl p-4 text-sm"
                    :class="{
                        'bg-leaf-50 text-leaf-800': upiState === 'razorpayLive',
                        'bg-orange-50 text-orange-900': upiState === 'razorpayTest',
                        'bg-plum-50 text-plum-800': upiState === 'manual',
                        'bg-stone-100 text-stone-700': upiState === 'soon',
                    }"
                >
                    <AppIcon :name="upiState === 'soon' ? 'info' : upiState === 'manual' ? 'qr' : 'shield'" class="mt-0.5 shrink-0" />
                    <div>
                        <p class="font-semibold">{{ $t(`upi.state.${upiState}.title`) }}</p>
                        <p class="mt-0.5">{{ $t(`upi.state.${upiState}.body`) }}</p>
                        <p v-if="payments.upi_live === 'razorpay' && !payments.razorpay_webhook_configured" class="mt-2 font-medium text-orange-800">{{ $t('upi.webhookMissing') }}</p>
                        <p v-if="payments.upi_live === 'razorpay'" class="mt-2 text-xs">{{ $t('upi.webhookUrl') }} <code class="rounded bg-white/70 px-1.5 py-0.5 break-all">{{ payments.webhook_url }}</code></p>
                    </div>
                </div>
                <p class="text-xs text-stone-500">{{ $t('upi.envHint') }}</p>
            </section>

            <!-- Manual UPI scan & pay (only when UPI_DRIVER=manual) -->
            <section v-if="manualUpi" class="card grid gap-4 p-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="font-semibold">{{ $t('upi.settingsTitle') }}</h2>
                    <p class="mt-1 text-sm text-stone-500">{{ $t('upi.settingsHint') }}</p>
                </div>
                <BaseInput v-model="form.data.upi_id" :label="$t('upi.id')" placeholder="yourname@okaxis" :error="form.errors.upi_id" maxlength="100" autocomplete="off" />
                <BaseInput v-model="form.data.upi_payee_name" :label="$t('upi.payeeName')" :placeholder="form.data.store_name" :error="form.errors.upi_payee_name" maxlength="60" />
                <div class="flex flex-col gap-4 rounded-xl bg-stone-50 p-4 sm:col-span-2 sm:flex-row sm:items-center">
                    <div class="grid h-28 w-28 shrink-0 place-items-center overflow-hidden rounded-xl bg-white ring-1 ring-stone-200">
                        <img v-if="upiQrUrl" :src="upiQrUrl" alt="" class="h-full w-full object-contain" />
                        <AppIcon v-else name="qr" :size="40" class="text-stone-300" />
                    </div>
                    <div>
                        <p class="font-medium">{{ $t('upi.storeQr') }}</p>
                        <p class="mt-1 text-sm text-stone-500">{{ upiQrUrl ? $t('upi.storeQrActive') : $t('upi.storeQrNone') }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <label class="btn-outline btn-sm cursor-pointer" :class="{ 'pointer-events-none opacity-60': upiQrBusy }">
                                <AppIcon name="upload" :size="14" /> {{ upiQrBusy ? $t('common.saving') : upiQrUrl ? $t('banner.replace') : $t('upi.uploadQr') }}
                                <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="changeUpiQr" />
                            </label>
                            <button v-if="upiQrUrl" type="button" class="btn-ghost btn-sm text-red-600" :disabled="upiQrBusy" @click="changeUpiQr()">
                                <AppIcon name="trash" :size="14" /> {{ $t('upi.removeQr') }}
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Business & legal details (shown on policy / contact pages) -->
            <section class="card grid gap-4 p-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="font-semibold">{{ $t('legal.title') }}</h2>
                    <p class="mt-1 text-sm text-stone-500">{{ $t('legal.hint') }}</p>
                </div>
                <BaseInput v-model="form.data.legal_name" :label="$t('legal.legalName')" :placeholder="form.data.store_name" :error="form.errors.legal_name" maxlength="150" />
                <BaseInput v-model="form.data.store_hours" :label="$t('legal.hours')" :error="form.errors.store_hours" maxlength="100" />
                <BaseInput v-model="form.data.fssai_number" :label="$t('legal.fssai')" inputmode="numeric" maxlength="14" :error="form.errors.fssai_number" />
                <BaseInput v-model="form.data.gstin" :label="$t('legal.gstin')" maxlength="15" :error="form.errors.gstin" />
                <BaseInput v-model="form.data.grievance_officer" :label="$t('legal.grievanceOfficer')" :error="form.errors.grievance_officer" maxlength="100" />
            </section>
            <section class="card flex flex-col gap-5 p-6 sm:flex-row sm:items-center">
                <div class="grid h-40 w-32 shrink-0 place-items-center overflow-hidden rounded-xl bg-gradient-to-br from-plum-700 to-brand-700">
                    <img :src="heroImageUrl || '/images/hero/nammalvar.jpg'" alt="" class="h-full w-full object-cover object-[38%_30%]" />
                </div>
                <div>
                    <h2 class="font-semibold">{{ $t('banner.title') }}</h2>
                    <p class="mt-1 text-sm text-stone-500">{{ $t('banner.hint') }}</p>
                    <p v-if="!heroImageUrl" class="mt-1 text-sm text-plum-700">{{ $t('banner.none') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <label class="btn-outline btn-sm cursor-pointer" :class="{ 'pointer-events-none opacity-60': heroBusy }">
                            <AppIcon name="upload" :size="14" /> {{ heroBusy ? $t('common.saving') : heroImageUrl ? $t('banner.replace') : $t('banner.upload') }}
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="changeHeroImage" />
                        </label>
                        <button v-if="heroImageUrl" type="button" class="btn-ghost btn-sm text-red-600" :disabled="heroBusy" @click="changeHeroImage()">
                            <AppIcon name="trash" :size="14" /> {{ $t('banner.remove') }}
                        </button>
                    </div>
                </div>
            </section>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary" :disabled="form.submitting">{{ form.submitting ? $t('common.saving') : $t('common.save') }}</button>
            </div>
        </form>
    </div>
</template>
