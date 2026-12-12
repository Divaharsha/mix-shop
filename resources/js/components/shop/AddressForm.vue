<script setup>
import BaseInput from '@/components/ui/BaseInput.vue';
import { useForm } from '@/composables/useForm';
import { addressRules } from '@/utils/validators';
import { accountApi } from '@/api/services';

/** Create / edit an address. Emits "saved" with the saved address. */
const props = defineProps({
    address: { type: Object, default: null },
    defaultName: { type: String, default: '' },
    defaultPhone: { type: String, default: '' },
});
const emit = defineEmits(['saved', 'cancel']);

const form = useForm(
    props.address
        ? { ...props.address }
        : { name: props.defaultName, phone: props.defaultPhone, line1: '', line2: '', landmark: '', city: '', district: '', state: 'Tamil Nadu', pincode: '', is_default: false },
    addressRules,
);

async function save() {
    const { ok, result } = await form.submit((data) =>
        props.address ? accountApi.addresses.update(props.address.id, data) : accountApi.addresses.create(data),
    );
    if (ok) emit('saved', result.data);
}
</script>

<template>
    <form class="grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="save">
        <BaseInput v-model="form.data.name" :label="$t('address.name')" :error="form.errors.name" required autocomplete="name" @blur="form.validateField('name')" />
        <BaseInput v-model="form.data.phone" :label="$t('address.phone')" :error="form.errors.phone" required type="tel" inputmode="numeric" maxlength="14" autocomplete="tel" @blur="form.validateField('phone')" />
        <BaseInput v-model="form.data.line1" class="sm:col-span-2" :label="$t('address.line1')" :error="form.errors.line1" required autocomplete="address-line1" @blur="form.validateField('line1')" />
        <BaseInput v-model="form.data.line2" :label="$t('address.line2')" :error="form.errors.line2" autocomplete="address-line2" />
        <BaseInput v-model="form.data.landmark" :label="$t('address.landmark')" :error="form.errors.landmark" />
        <BaseInput v-model="form.data.city" :label="$t('address.city')" :error="form.errors.city" required autocomplete="address-level2" @blur="form.validateField('city')" />
        <BaseInput v-model="form.data.district" :label="$t('address.district')" :error="form.errors.district" required @blur="form.validateField('district')" />
        <BaseInput v-model="form.data.state" :label="$t('address.state')" :error="form.errors.state" required autocomplete="address-level1" @blur="form.validateField('state')" />
        <BaseInput v-model="form.data.pincode" :label="$t('address.pincode')" :error="form.errors.pincode" required inputmode="numeric" maxlength="6" autocomplete="postal-code" @blur="form.validateField('pincode')" />
        <label class="flex items-center gap-2 text-sm sm:col-span-2">
            <input v-model="form.data.is_default" type="checkbox" class="h-4 w-4 rounded accent-brand-600" />
            {{ $t('address.isDefault') }}
        </label>
        <div class="flex justify-end gap-2 sm:col-span-2">
            <button type="button" class="btn-outline" @click="emit('cancel')">{{ $t('common.cancel') }}</button>
            <button type="submit" class="btn-primary" :disabled="form.submitting">
                {{ form.submitting ? $t('common.saving') : $t('common.save') }}
            </button>
        </div>
    </form>
</template>
