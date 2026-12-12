<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import AddressForm from '@/components/shop/AddressForm.vue';
import AddressBlock from '@/components/shop/AddressBlock.vue';
import { accountApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useAuth } from '@/stores/auth';
import { useToast } from '@/stores/toast';
import { useConfirm } from '@/stores/confirm';

const { t } = useI18n();
const auth = useAuth();
const toast = useToast();
const confirm = useConfirm();
const addresses = ref(null);
const editing = ref(null); // null = closed, {} = new, address = edit
const formOpen = ref(false);

async function load() {
    addresses.value = (await accountApi.addresses.list()).data;
}
onMounted(load);

function open(address = null) {
    editing.value = address;
    formOpen.value = true;
}

async function onSaved() {
    formOpen.value = false;
    await load();
}

async function makeDefault(address) {
    try {
        const res = await accountApi.addresses.update(address.id, { ...address, is_default: true });
        toast.success(res.message);
        await load();
    } catch (e) {
        toast.error(errorMessage(e));
    }
}

async function remove(address) {
    if (!(await confirm.ask(t('account.deleteAddressConfirm')))) return;
    try {
        const res = await accountApi.addresses.remove(address.id);
        toast.success(res.message);
        await load();
    } catch (e) {
        toast.error(errorMessage(e));
    }
}
</script>

<template>
    <div>
        <div class="mb-5 flex items-center justify-between">
            <h1 class="text-2xl font-bold">{{ $t('account.addresses') }}</h1>
            <button type="button" class="btn-primary" @click="open()"><AppIcon name="plus" :size="16" /> {{ $t('checkout.addNewAddress') }}</button>
        </div>
        <LoadingSpinner v-if="!addresses" block />
        <EmptyState v-else-if="!addresses.length" icon="map-pin" :title="$t('account.noAddresses')" />
        <div v-else class="grid gap-4 sm:grid-cols-2">
            <div v-for="a in addresses" :key="a.id" class="card flex flex-col p-5" :class="{ 'ring-2 ring-brand-200': a.is_default }">
                <span v-if="a.is_default" class="mb-2 w-fit rounded-full bg-plum-100 px-2 py-0.5 text-xs font-semibold text-plum-700">{{ $t('account.defaultAddress') }}</span>
                <AddressBlock :address="a" />
                <div class="mt-4 flex flex-wrap gap-2 border-t border-stone-100 pt-3">
                    <button type="button" class="btn-ghost btn-sm" @click="open(a)"><AppIcon name="edit" :size="14" /> {{ $t('common.edit') }}</button>
                    <button v-if="!a.is_default" type="button" class="btn-ghost btn-sm" @click="makeDefault(a)">{{ $t('account.makeDefault') }}</button>
                    <button type="button" class="btn-ghost btn-sm ml-auto text-red-600" @click="remove(a)"><AppIcon name="trash" :size="14" /> {{ $t('common.delete') }}</button>
                </div>
            </div>
        </div>

        <ModalDialog :open="formOpen" :title="editing ? $t('address.edit') : $t('address.new')" size="lg" @close="formOpen = false">
            <AddressForm v-if="formOpen" :key="editing?.id || 'new'" :address="editing" :default-name="auth.user?.name" :default-phone="auth.user?.phone" @saved="onSaved" @cancel="formOpen = false" />
        </ModalDialog>
    </div>
</template>
