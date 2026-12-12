<script setup>
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import StarRating from '@/components/ui/StarRating.vue';
import { adminApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useResourceList } from '@/composables/useResourceList';
import { useLocaleText } from '@/composables/useLocaleText';
import { useToast } from '@/stores/toast';
import { useConfirm } from '@/stores/confirm';
import { formatDate } from '@/utils/format';

const { t, locale } = useI18n();
const { tr } = useLocaleText();
const toast = useToast();
const confirm = useConfirm();
const list = useResourceList(adminApi.reviews, { status: '', rating: '' });

async function toggle(review) {
    try {
        const res = await adminApi.reviews.toggle(review.id);
        review.is_approved = res.data.is_approved;
        toast.success(res.message);
    } catch (e) {
        toast.error(errorMessage(e));
    }
}

async function remove(review) {
    if (!(await confirm.ask(t('admin.deleteReviewConfirm')))) return;
    try {
        toast.success((await adminApi.reviews.remove(review.id)).message);
        list.load();
    } catch (e) {
        toast.error(errorMessage(e));
    }
}
</script>

<template>
    <div>
        <h1 class="mb-6 text-2xl font-bold">{{ $t('admin.reviews') }}</h1>
        <div class="card mb-4 flex flex-wrap gap-3 p-4">
            <select v-model="list.filters.status" class="input w-auto" @change="list.apply()">
                <option value="">{{ $t('admin.allStatus') }}</option>
                <option value="approved">{{ $t('admin.approved') }}</option>
                <option value="hidden">{{ $t('admin.hidden') }}</option>
            </select>
            <select v-model="list.filters.rating" class="input w-auto" @change="list.apply()">
                <option value="">{{ $t('admin.rating') }}: {{ $t('common.all') }}</option>
                <option v-for="n in [5, 4, 3, 2, 1]" :key="n" :value="String(n)">{{ n }} ★</option>
            </select>
        </div>
        <LoadingSpinner v-if="list.loading" block />
        <p v-else-if="!list.items.length" class="card p-8 text-center text-stone-500">{{ $t('common.noResults') }}</p>
        <div v-else class="space-y-3">
            <article v-for="r in list.items" :key="r.id" class="card p-5" :class="{ 'opacity-60': !r.is_approved }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <RouterLink :to="{ name: 'product', params: { slug: r.product.slug } }" target="_blank" class="font-semibold hover:text-brand-600">{{ tr(r.product.name) }}</RouterLink>
                        <p class="text-xs text-stone-500">{{ r.author }} · {{ r.customer_email }} · {{ formatDate(r.created_at, locale) }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="btn-outline btn-sm" @click="toggle(r)"><AppIcon :name="r.is_approved ? 'eye-off' : 'eye'" :size="14" /> {{ r.is_approved ? $t('admin.hide') : $t('admin.show') }}</button>
                        <button type="button" class="btn-ghost btn-sm text-red-600" :aria-label="$t('common.delete')" @click="remove(r)"><AppIcon name="trash" :size="14" /></button>
                    </div>
                </div>
                <StarRating :value="r.rating" class="mt-2" />
                <p v-if="r.title" class="mt-1 font-medium">{{ r.title }}</p>
                <p v-if="r.comment" class="text-stone-700">{{ r.comment }}</p>
            </article>
        </div>
        <PaginationBar :meta="list.meta" @change="list.goTo" />
    </div>
</template>
