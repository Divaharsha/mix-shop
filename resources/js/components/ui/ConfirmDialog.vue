<script setup>
import ModalDialog from './ModalDialog.vue';
import { useConfirm } from '@/stores/confirm';

const confirm = useConfirm();
</script>

<template>
    <ModalDialog :open="confirm.open" :title="$t('common.confirm')" size="sm" @close="confirm.answer(false)">
        <p class="text-stone-700">{{ confirm.message }}</p>
        <template #footer>
            <button type="button" class="btn-outline" @click="confirm.answer(false)">{{ $t('common.no') }}</button>
            <button type="button" :class="confirm.danger ? 'btn-danger' : 'btn-primary'" @click="confirm.answer(true)">{{ $t('common.yes') }}</button>
        </template>
    </ModalDialog>
</template>
