<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import { adminApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useResourceList } from '@/composables/useResourceList';
import { useLocaleText } from '@/composables/useLocaleText';
import { useToast } from '@/stores/toast';
import { useConfirm } from '@/stores/confirm';
import { formatMoney } from '@/utils/format';
import { downloadBlob } from '@/utils/download';

const { t } = useI18n();
const { tr } = useLocaleText();
const toast = useToast();
const confirm = useConfirm();
const categories = ref([]);
const list = useResourceList(adminApi.products, { search: '', category_id: '', status: '' });

onMounted(async () => {
    categories.value = (await adminApi.categories.list()).data;
});

const totalStock = (p) => p.variants.reduce((s, v) => s + v.stock, 0);

async function downloadQr(product) {
    try {
        downloadBlob(await adminApi.products.qr(product.id, 'png'), `mathi-qr-${product.slug}.png`);
    } catch (e) {
        toast.error(errorMessage(e));
    }
}

async function remove(product) {
    if (!(await confirm.ask(t('admin.deleteConfirm', { name: tr(product.name) })))) return;
    try {
        toast.success((await adminApi.products.remove(product.id)).message);
        list.load();
    } catch (e) {
        toast.error(errorMessage(e));
    }
}
</script>

<template>
    <div>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">{{ $t('admin.products') }}</h1>
            <RouterLink :to="{ name: 'admin.products.new' }" class="btn-primary"><AppIcon name="plus" :size="16" /> {{ $t('admin.addProduct') }}</RouterLink>
        </div>

        <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_200px_160px_auto]" @submit.prevent="list.apply()">
            <input v-model="list.filters.search" type="search" class="input" :placeholder="`${$t('common.search')} (name / SKU)`" />
            <select v-model="list.filters.category_id" class="input" @change="list.apply()">
                <option value="">{{ $t('shop.allCategories') }}</option>
                <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ tr(c.name) }}</option>
            </select>
            <select v-model="list.filters.status" class="input" @change="list.apply()">
                <option value="">{{ $t('admin.allStatus') }}</option>
                <option value="active">{{ $t('common.active') }}</option>
                <option value="inactive">{{ $t('common.inactive') }}</option>
                <option value="low_stock">{{ $t('admin.lowStockFilter') }}</option>
            </select>
            <button type="submit" class="btn-outline"><AppIcon name="search" :size="16" /> {{ $t('common.search') }}</button>
        </form>

        <div class="card overflow-hidden">
            <LoadingSpinner v-if="list.loading" block />
            <p v-else-if="!list.items.length" class="p-8 text-center text-stone-500">{{ $t('admin.noProducts') }}</p>
            <div v-else class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr><th>{{ $t('admin.product') }}</th><th>{{ $t('admin.category') }}</th><th>{{ $t('admin.variants') }}</th><th>{{ $t('admin.stock') }}</th><th>{{ $t('admin.rating') }}</th><th>{{ $t('common.status') }}</th><th class="text-right">{{ $t('common.actions') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="p in list.items" :key="p.id" class="hover:bg-stone-50">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="h-11 w-11 shrink-0 overflow-hidden rounded-lg"><ProductImage :src="p.image_url" :name="p.name" :category="p.category?.slug" compact /></div>
                                    <div class="min-w-0">
                                        <p class="font-semibold">{{ tr(p.name) }}</p>
                                        <p class="font-tamil text-xs text-stone-500">{{ p.name.ta }}</p>
                                    </div>
                                    <AppIcon v-if="p.is_featured" name="star" :size="14" filled class="text-turmeric-500" />
                                </div>
                            </td>
                            <td class="text-stone-600">{{ tr(p.category?.name) }}</td>
                            <td class="text-xs whitespace-nowrap">
                                <div v-for="v in p.variants" :key="v.id">{{ v.label }} — {{ formatMoney(v.price) }}</div>
                            </td>
                            <td><span class="font-semibold" :class="totalStock(p) <= 10 ? 'text-amber-700' : ''">{{ totalStock(p) }}</span></td>
                            <td class="whitespace-nowrap">{{ p.rating_count ? `${p.avg_rating} ★ (${p.rating_count})` : '—' }}</td>
                            <td>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="p.is_active ? 'bg-leaf-100 text-leaf-700' : 'bg-stone-200 text-stone-600'">{{ p.is_active ? $t('common.active') : $t('common.inactive') }}</span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <button type="button" class="btn-ghost btn-sm" :title="$t('qr.downloadPng')" :aria-label="`${$t('qr.downloadPng')} — ${tr(p.name)}`" @click="downloadQr(p)"><AppIcon name="qr" :size="14" /></button>
                                <RouterLink :to="{ name: 'admin.products.edit', params: { id: p.id } }" class="btn-ghost btn-sm" :aria-label="$t('common.edit')"><AppIcon name="edit" :size="14" /></RouterLink>
                                <button type="button" class="btn-ghost btn-sm text-red-600" :aria-label="$t('common.delete')" @click="remove(p)"><AppIcon name="trash" :size="14" /></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <PaginationBar :meta="list.meta" @change="list.goTo" />
    </div>
</template>
