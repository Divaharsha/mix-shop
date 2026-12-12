<script setup>
import { onMounted, ref } from 'vue';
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
const form = useForm(
    { store_name: '', store_phone: '', store_email: '', store_address: '', shipping_fee: 0, free_shipping_threshold: 0, cod_enabled: true, cod_max_order_value: 0 },
    {
        store_name: [rules.required(), rules.maxLength(100)],
        store_phone: [rules.required(), rules.maxLength(30)],
        store_email: [rules.required(), rules.email()],
        store_address: [rules.required(), rules.maxLength(300)],
        shipping_fee: [rules.required(), rules.number(), rules.min(0)],
        free_shipping_threshold: [rules.required(), rules.number(), rules.min(0)],
        cod_max_order_value: [rules.required(), rules.number(), rules.min(0)],
    },
);

onMounted(async () => {
    const { data } = await adminApi.settings.get();
    heroImageUrl.value = data.hero_image_url;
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
            <section class="card grid gap-4 p-6 sm:grid-cols-2">
                <h2 class="font-semibold sm:col-span-2">{{ $t('admin.shippingSettings') }}</h2>
                <BaseInput v-model="form.data.shipping_fee" type="number" min="0" :label="$t('admin.shippingFee')" :error="form.errors.shipping_fee" required />
                <BaseInput v-model="form.data.free_shipping_threshold" type="number" min="0" :label="$t('admin.freeShippingThreshold')" :error="form.errors.free_shipping_threshold" required />
                <div class="flex items-center sm:col-span-2"><BaseToggle v-model="form.data.cod_enabled" :label="$t('admin.codEnabled')" /></div>
                <BaseInput v-model="form.data.cod_max_order_value" type="number" min="0" :label="$t('admin.codMax')" :error="form.errors.cod_max_order_value" required />
                <p class="flex items-center gap-2 rounded-xl bg-plum-50 p-3 text-sm text-plum-700 sm:col-span-2"><AppIcon name="info" :size="18" /> {{ $t('admin.upiNote') }}</p>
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
