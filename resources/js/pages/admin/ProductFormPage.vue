<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseToggle from '@/components/ui/BaseToggle.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import ProductQrCard from '@/components/admin/ProductQrCard.vue';
import { adminApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useForm } from '@/composables/useForm';
import { useLocaleText } from '@/composables/useLocaleText';
import { useToast } from '@/stores/toast';

const props = defineProps({ id: { type: String, default: null } });
const router = useRouter();
const { t } = useI18n();
const { tr } = useLocaleText();
const toast = useToast();

const blank = () => ({ en: '', ta: '' });
const emptyVariant = () => ({ id: null, label: '', sku: '', price: '', mrp: '', stock: 0, is_active: true });

const loading = ref(true);
const categories = ref([]);
const imageUrl = ref(null);
const product = ref(null); // saved product (for the QR card)
const uploading = ref(false);
const form = useForm({
    category_id: '',
    name: blank(),
    slug: '',
    short_description: blank(),
    description: blank(),
    how_to_use: blank(),
    ingredients: [],
    variants: [emptyVariant()],
    is_active: true,
    is_featured: false,
});

onMounted(async () => {
    try {
        categories.value = (await adminApi.categories.list()).data;
        if (props.id) {
            const p = (await adminApi.products.find(props.id)).data;
            product.value = p;
            imageUrl.value = p.image_url;
            form.reset({
                category_id: p.category_id,
                name: { ...blank(), ...p.name },
                slug: p.slug,
                short_description: { ...blank(), ...(p.short_description || {}) },
                description: { ...blank(), ...(p.description || {}) },
                how_to_use: { ...blank(), ...(p.how_to_use || {}) },
                ingredients: (p.ingredients || []).map((i) => ({ en: i.en || '', ta: i.ta || '' })),
                variants: p.variants.map((v) => ({ id: v.id, label: v.label, sku: v.sku, price: v.price, mrp: v.mrp ?? '', stock: v.stock, is_active: v.is_active })),
                is_active: p.is_active,
                is_featured: p.is_featured,
            });
        }
    } catch (e) {
        toast.error(errorMessage(e));
    } finally {
        loading.value = false;
    }
});

/** Client-side checks mirroring ProductRequest; keys match Laravel's dotted error keys. */
function validate() {
    form.clearErrors();
    const req = t('validation.required');
    const d = form.data;
    if (!d.category_id) form.errors.category_id = req;
    if (!d.name.en.trim()) form.errors['name.en'] = req;
    if (!d.name.ta.trim()) form.errors['name.ta'] = req;
    d.ingredients.forEach((ing, i) => { if (!ing.en.trim()) form.errors[`ingredients.${i}.en`] = req; });
    const skus = new Set();
    d.variants.forEach((v, i) => {
        if (!String(v.label).trim()) form.errors[`variants.${i}.label`] = req;
        if (!String(v.sku).trim()) form.errors[`variants.${i}.sku`] = req;
        else if (!/^[A-Za-z0-9_-]+$/.test(v.sku)) form.errors[`variants.${i}.sku`] = 'A–Z, 0–9, - and _ only';
        else if (skus.has(v.sku.toUpperCase())) form.errors[`variants.${i}.sku`] = 'Duplicate SKU';
        skus.add(String(v.sku).toUpperCase());
        if (!(Number(v.price) >= 1)) form.errors[`variants.${i}.price`] = t('validation.min', { min: 1 });
        if (v.mrp !== '' && v.mrp !== null && Number(v.mrp) < Number(v.price)) form.errors[`variants.${i}.mrp`] = `≥ ${t('admin.price')}`;
        if (!(Number.isInteger(Number(v.stock)) && Number(v.stock) >= 0)) form.errors[`variants.${i}.stock`] = t('validation.min', { min: 0 });
    });
    return Object.keys(form.errors).length === 0;
}

async function save() {
    if (!validate()) {
        toast.error(t('validation.fixErrors'));
        return;
    }
    const payload = {
        ...form.data,
        variants: form.data.variants.map((v) => ({ ...v, mrp: v.mrp === '' ? null : v.mrp })),
    };
    const { ok, result } = await form.submit(
        () => (props.id ? adminApi.products.update(props.id, payload) : adminApi.products.create(payload)),
        { validateFirst: false },
    );
    if (!ok) return;
    product.value = result.data; // a new product gets its unique QR code on creation
    if (!props.id) router.replace({ name: 'admin.products.edit', params: { id: result.data.id } });
}

async function upload(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        toast.error(t('admin.imageHint'));
        return;
    }
    uploading.value = true;
    try {
        const res = await adminApi.products.uploadImage(props.id, file);
        imageUrl.value = res.data.image_url;
        toast.success(res.message);
    } catch (e) {
        toast.error(errorMessage(e));
    } finally {
        uploading.value = false;
    }
}

const err = (key) => form.errors[key] || '';
</script>

<template>
    <div class="max-w-5xl">
        <RouterLink :to="{ name: 'admin.products' }" class="mb-3 inline-flex items-center gap-1 text-sm text-stone-500 hover:text-brand-600"><AppIcon name="chevron-left" :size="16" /> {{ $t('admin.products') }}</RouterLink>
        <h1 class="mb-6 text-2xl font-bold">{{ id ? $t('admin.editProduct') : $t('admin.newProduct') }}</h1>
        <LoadingSpinner v-if="loading" block />

        <form v-else class="space-y-6" novalidate @submit.prevent="save">
            <section class="card grid gap-4 p-6 md:grid-cols-2">
                <BaseInput v-model="form.data.name.en" :label="`${$t('admin.productName')} — ${$t('admin.english')}`" :error="err('name.en')" required maxlength="150" />
                <BaseInput v-model="form.data.name.ta" class="font-tamil" :label="`${$t('admin.productName')} — ${$t('admin.tamil')}`" :error="err('name.ta')" required maxlength="150" />
                <div>
                    <label class="label">{{ $t('admin.category') }} <span class="text-brand-600">*</span></label>
                    <select v-model="form.data.category_id" class="input" :class="{ 'input-error': err('category_id') }">
                        <option value="">—</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ tr(c.name) }}</option>
                    </select>
                    <p v-if="err('category_id')" class="field-error">{{ err('category_id') }}</p>
                </div>
                <BaseInput v-model="form.data.slug" :label="$t('admin.slug')" :error="err('slug')" :hint="$t('admin.slugHint')" maxlength="150" />
                <div class="flex flex-wrap gap-6 md:col-span-2">
                    <BaseToggle v-model="form.data.is_active" :label="$t('admin.visible')" />
                    <BaseToggle v-model="form.data.is_featured" :label="$t('admin.featured')" />
                </div>
            </section>

            <!-- Image -->
            <section class="card flex flex-col gap-4 p-6 sm:flex-row sm:items-center">
                <div class="h-32 w-32 shrink-0 overflow-hidden rounded-xl border border-stone-200">
                    <ProductImage :src="imageUrl" :name="form.data.name" compact />
                </div>
                <div>
                    <h2 class="font-semibold">{{ $t('admin.image') }}</h2>
                    <p class="mt-1 text-sm text-stone-500">{{ id ? $t('admin.imageHint') : $t('admin.saveFirst') }}</p>
                    <label v-if="id" class="btn-outline mt-3 cursor-pointer" :class="{ 'pointer-events-none opacity-60': uploading }">
                        <AppIcon name="upload" :size="16" /> {{ uploading ? $t('common.saving') : $t('admin.uploadImage') }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="upload" />
                    </label>
                </div>
            </section>

            <!-- QR code for the physical pack -->
            <ProductQrCard v-if="product?.qr_url" :key="product.id" :product="product" />
            <p v-else class="card flex items-center gap-2 p-4 text-sm text-stone-500"><AppIcon name="qr" :size="16" /> {{ $t('qr.afterSave') }}</p>

            <!-- Descriptions -->
            <section class="card grid gap-4 p-6 md:grid-cols-2">
                <template v-for="field in ['short_description', 'description', 'how_to_use']" :key="field">
                    <BaseInput v-model="form.data[field].en" textarea :rows="field === 'short_description' ? 2 : 4" :label="`${$t({ short_description: 'admin.shortDescription', description: 'admin.description', how_to_use: 'admin.howToUse' }[field])} — ${$t('admin.english')}`" :error="err(`${field}.en`)" />
                    <BaseInput v-model="form.data[field].ta" textarea class="font-tamil" :rows="field === 'short_description' ? 2 : 4" :label="`${$t({ short_description: 'admin.shortDescription', description: 'admin.description', how_to_use: 'admin.howToUse' }[field])} — ${$t('admin.tamil')}`" :error="err(`${field}.ta`)" />
                </template>
            </section>

            <!-- Ingredients -->
            <section class="card p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold">{{ $t('admin.ingredients') }} ({{ form.data.ingredients.length }})</h2>
                    <button type="button" class="btn-outline btn-sm" @click="form.data.ingredients.push(blank())"><AppIcon name="plus" :size="14" /> {{ $t('admin.addIngredient') }}</button>
                </div>
                <div class="space-y-2">
                    <div v-for="(ing, i) in form.data.ingredients" :key="i" class="grid grid-cols-[1fr_1fr_auto] gap-2">
                        <div>
                            <input v-model="ing.en" class="input" :class="{ 'input-error': err(`ingredients.${i}.en`) }" :placeholder="$t('admin.english')" maxlength="100" />
                            <p v-if="err(`ingredients.${i}.en`)" class="field-error">{{ err(`ingredients.${i}.en`) }}</p>
                        </div>
                        <input v-model="ing.ta" class="input font-tamil" :placeholder="$t('admin.tamil')" maxlength="100" />
                        <button type="button" class="btn-ghost p-2 text-red-600" :aria-label="$t('common.delete')" @click="form.data.ingredients.splice(i, 1)"><AppIcon name="trash" :size="16" /></button>
                    </div>
                </div>
            </section>

            <!-- Variants -->
            <section class="card p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold">{{ $t('admin.variants') }}</h2>
                    <button type="button" class="btn-outline btn-sm" :disabled="form.data.variants.length >= 10" @click="form.data.variants.push(emptyVariant())"><AppIcon name="plus" :size="14" /> {{ $t('admin.addVariant') }}</button>
                </div>
                <p v-if="err('variants')" class="field-error mb-2">{{ err('variants') }}</p>
                <div class="space-y-3">
                    <div v-for="(v, i) in form.data.variants" :key="v.id || `n${i}`" class="grid grid-cols-2 gap-3 rounded-xl border border-stone-200 p-3 md:grid-cols-[1fr_1.4fr_1fr_1fr_0.8fr_auto_auto] md:items-start">
                        <BaseInput v-model="v.label" :label="$t('admin.label')" :error="err(`variants.${i}.label`)" placeholder="250 g" maxlength="50" />
                        <BaseInput v-model="v.sku" :label="$t('admin.sku')" :error="err(`variants.${i}.sku`)" placeholder="MTH-XXX-250G" maxlength="60" />
                        <BaseInput v-model="v.price" type="number" min="1" step="0.01" :label="$t('admin.price')" :error="err(`variants.${i}.price`)" />
                        <BaseInput v-model="v.mrp" type="number" min="0" step="0.01" :label="$t('admin.mrp')" :error="err(`variants.${i}.mrp`)" />
                        <BaseInput v-model="v.stock" type="number" min="0" step="1" :label="$t('admin.stock')" :error="err(`variants.${i}.stock`)" />
                        <div class="pt-7"><BaseToggle v-model="v.is_active" /></div>
                        <button type="button" class="btn-ghost mt-6 p-2 text-red-600 disabled:opacity-30" :disabled="form.data.variants.length === 1" :aria-label="$t('common.delete')" @click="form.data.variants.splice(i, 1)"><AppIcon name="trash" :size="16" /></button>
                    </div>
                </div>
            </section>

            <div class="sticky bottom-0 -mx-4 flex justify-end gap-2 border-t border-stone-200 bg-stone-100/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
                <RouterLink :to="{ name: 'admin.products' }" class="btn-outline">{{ $t('common.cancel') }}</RouterLink>
                <button type="submit" class="btn-primary" :disabled="form.submitting">{{ form.submitting ? $t('common.saving') : $t('common.save') }}</button>
            </div>
        </form>
    </div>
</template>
