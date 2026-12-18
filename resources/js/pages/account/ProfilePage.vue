<script setup>
import BaseInput from '@/components/ui/BaseInput.vue';
import BaseSelect from '@/components/ui/BaseSelect.vue';
import { useForm } from '@/composables/useForm';
import { rules } from '@/utils/validators';
import { accountApi } from '@/api/services';
import { useAuth } from '@/stores/auth';
import { setLocale } from '@/i18n';

const auth = useAuth();

const profile = useForm(
    { name: auth.user.name, email: auth.user.email || '', phone: auth.user.phone || '', preferred_locale: auth.user.preferred_locale || 'en' },
    {
        name: [rules.required(), rules.minLength(2), rules.maxLength(100)],
        email: [rules.email(), rules.maxLength(150)],
        phone: [rules.required(), rules.mobile()],
    },
);

const password = useForm(
    { current_password: '', password: '', password_confirmation: '' },
    {
        current_password: [rules.required()],
        password: [rules.required(), rules.password()],
        password_confirmation: [rules.required(), rules.sameAs('password')],
    },
);

async function saveProfile() {
    const { ok, result } = await profile.submit((data) => accountApi.updateProfile(data));
    if (ok) {
        auth.setUser(result.data);
        setLocale(result.data.preferred_locale);
    }
}

async function savePassword() {
    const { ok } = await password.submit((data) => accountApi.updatePassword(data));
    if (ok) password.reset();
}
</script>

<template>
    <div class="space-y-6">
        <h1 class="text-2xl font-bold">{{ $t('account.profile') }}</h1>

        <form class="card grid gap-4 p-6 sm:grid-cols-2" novalidate @submit.prevent="saveProfile">
            <BaseInput v-model="profile.data.name" class="sm:col-span-2" :label="$t('auth.name')" :error="profile.errors.name" required />
            <BaseInput v-model="profile.data.email" type="email" :label="`${$t('auth.email')} (${$t('common.optional')})`" :error="profile.errors.email" />
            <BaseInput v-model="profile.data.phone" type="tel" maxlength="14" :label="$t('auth.phone')" :error="profile.errors.phone" required />
            <BaseSelect
                v-model="profile.data.preferred_locale"
                :label="$t('account.preferredLanguage')"
                :options="[{ value: 'en', label: 'English' }, { value: 'ta', label: 'தமிழ்' }]"
            />
            <div class="flex items-end justify-end sm:col-span-1">
                <button type="submit" class="btn-primary" :disabled="profile.submitting">{{ profile.submitting ? $t('common.saving') : $t('account.saveProfile') }}</button>
            </div>
        </form>

        <form class="card grid gap-4 p-6 sm:grid-cols-3" novalidate @submit.prevent="savePassword">
            <h2 class="text-lg sm:col-span-3">{{ $t('account.changePassword') }}</h2>
            <BaseInput v-model="password.data.current_password" type="password" :label="$t('account.currentPassword')" :error="password.errors.current_password" autocomplete="current-password" required />
            <BaseInput v-model="password.data.password" type="password" :label="$t('account.newPassword')" :error="password.errors.password" :hint="$t('auth.passwordHint')" autocomplete="new-password" required />
            <BaseInput v-model="password.data.password_confirmation" type="password" :label="$t('auth.confirmPassword')" :error="password.errors.password_confirmation" autocomplete="new-password" required />
            <div class="flex justify-end sm:col-span-3">
                <button type="submit" class="btn-secondary" :disabled="password.submitting">{{ $t('account.changePassword') }}</button>
            </div>
        </form>
    </div>
</template>
