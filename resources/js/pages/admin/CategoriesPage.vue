<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseToggle from '@/components/ui/BaseToggle.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import { adminApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useForm } from '@/composables/useForm';
import { useLocaleText } from '@/composables/useLocaleText';
import { useToast } from '@/stores/toast';
import { useConfirm } from '@/stores/confirm';
import { useSettings } from '@/stores/settings';

const { t } = useI18n();
const { tr } = useLocaleText();
const toast = useToast();
const confirm = useConfirm();
const settings = useSettings();
const categories = ref(null);
const open = ref(false);
const editingId = ref(null);

const empty = { name: { en: '', ta: '' }, description: { en: '', ta: '' }, slug: '', sort_order: 0, is_active: true };
const form = useForm(empty);

async function load() {
    categories.value = (await adminApi.categories.list()).data;
}
onMounted(load);

function edit(category = null) {
    editingId.value = category?.id ?? null;
    form.reset(category
        ? { name: { en: '', ta: '', ...category.name }, description: { en: '', ta: '', ...(category.description || {}) }, slug: category.slug, sort_order: category.sort_order, is_active: category.is_active }
        : empty);
    open.value = true;
}

async function save() {
    form.clearErrors();
    if (!form.data.name.en.trim()) form.errors['name.en'] = t('validation.required');
    if (!form.data.name.ta.trim()) form.errors['name.ta'] = t('validation.required');
    if (Object.keys(form.errors).length) return;

    const { ok } = await form.submit(
        (data) => (editingId.value ? adminApi.categories.update(editingId.value, data) : adminApi.categories.create(data)),
        { validateFirst: false },
    );
    if (ok) {
        open.value = false;
        await load();
        settings.loaded = false;
        settings.load();
    }
}

async function remove(category) {
    if (!(await confirm.ask(t('admin.deleteCategoryConfirm', { name: tr(category.name) })))) return;
    try {
        toast.success((await adminApi.categories.remove(category.id)).message);
        await load();
    } catch (e) {
        toast.error(errorMessage(e));
    }
}
</script>

<template>
    <div>
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold">{{ $t('admin.categories') }}</h1>
            <button type="button" class="btn-primary" @click="edit()"><AppIcon name="plus" :size="16" /> {{ $t('admin.addCategory') }}</button>
        </div>
        <LoadingSpinner v-if="!categories" block />
        <div v-else class="card overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>#</th><th>{{ $t('admin.english') }}</th><th>{{ $t('admin.tamil') }}</th><th>{{ $t('admin.slug') }}</th><th>{{ $t('admin.productsCount') }}</th><th>{{ $t('common.status') }}</th><th class="text-right">{{ $t('common.actions') }}</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    <tr v-for="c in categories" :key="c.id" class="hover:bg-stone-50">
                        <td class="text-stone-400">{{ c.sort_order }}</td>
                        <td class="font-semibold">{{ c.name.en }}</td>
                        <td class="font-tamil">{{ c.name.ta }}</td>
                        <td class="font-mono text-xs text-stone-500">{{ c.slug }}</td>
                        <td>{{ c.products_count }}</td>
                        <td><span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="c.is_active ? 'bg-leaf-100 text-leaf-700' : 'bg-stone-200 text-stone-600'">{{ c.is_active ? $t('common.active') : $t('common.inactive') }}</span></td>
                        <td class="text-right whitespace-nowrap">
                            <button type="button" class="btn-ghost btn-sm" :aria-label="$t('common.edit')" @click="edit(c)"><AppIcon name="edit" :size="14" /></button>
                            <button type="button" class="btn-ghost btn-sm text-red-600" :aria-label="$t('common.delete')" @click="remove(c)"><AppIcon name="trash" :size="14" /></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ModalDialog :open="open" :title="editingId ? $t('admin.editCategory') : $t('admin.addCategory')" @close="open = false">
            <form id="category-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="save">
                <BaseInput v-model="form.data.name.en" :label="$t('admin.english')" :error="form.errors['name.en']" required maxlength="120" />
                <BaseInput v-model="form.data.name.ta" class="font-tamil" :label="$t('admin.tamil')" :error="form.errors['name.ta']" required maxlength="120" />
                <BaseInput v-model="form.data.description.en" textarea :rows="2" :label="`${$t('admin.description')} (EN)`" :error="form.errors['description.en']" maxlength="500" />
                <BaseInput v-model="form.data.description.ta" textarea :rows="2" class="font-tamil" :label="`${$t('admin.description')} (TA)`" :error="form.errors['description.ta']" maxlength="500" />
                <BaseInput v-model="form.data.slug" :label="$t('admin.slug')" :hint="$t('admin.slugHint')" :error="form.errors.slug" />
                <BaseInput v-model="form.data.sort_order" type="number" min="0" :label="$t('admin.sortOrder')" :error="form.errors.sort_order" />
                <BaseToggle v-model="form.data.is_active" :label="$t('admin.visible')" />
            </form>
            <template #footer>
                <button type="button" class="btn-outline" @click="open = false">{{ $t('common.cancel') }}</button>
                <button type="submit" form="category-form" class="btn-primary" :disabled="form.submitting">{{ $t('common.save') }}</button>
            </template>
        </ModalDialog>
    </div>
</template>
