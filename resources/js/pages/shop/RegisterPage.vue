<script setup>
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import BaseInput from '@/components/ui/BaseInput.vue';
import { useForm } from '@/composables/useForm';
import { rules } from '@/utils/validators';
import { useAuth } from '@/stores/auth';
import { useToast } from '@/stores/toast';

const route = useRoute();
const router = useRouter();
const { t, locale } = useI18n();
const auth = useAuth();
const toast = useToast();

const form = useForm(
    { name: '', email: '', phone: '', password: '', password_confirmation: '' },
    {
        name: [rules.required(), rules.minLength(2), rules.maxLength(100)],
        email: [rules.email(), rules.maxLength(150)], // optional, but checked when filled in
        phone: [rules.required(), rules.mobile()],
        password: [rules.required(), rules.password()],
        password_confirmation: [rules.required(), rules.sameAs('password')],
    },
);

async function submit() {
    const { ok, result } = await form.submit((data) => auth.register({ ...data, preferred_locale: locale.value }));
    if (!ok) return;
    toast.success(t('auth.welcome', { name: result.name }));
    const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') ? route.query.redirect : null;
    router.replace(redirect || { name: 'account' });
}
</script>

<template>
    <div class="container-page flex justify-center py-12">
        <div class="card w-full max-w-lg p-8">
            <img src="/images/logo.png" alt="Mathi" class="mx-auto h-20 w-auto" />
            <h1 class="mt-4 text-center text-2xl font-bold">{{ $t('auth.registerTitle') }}</h1>
            <p class="mt-1 text-center text-sm text-stone-500">{{ $t('auth.registerSubtitle') }}</p>

            <form class="mt-8 grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="submit">
                <BaseInput v-model="form.data.name" class="sm:col-span-2" :label="$t('auth.name')" :error="form.errors.name" autocomplete="name" required @blur="form.validateField('name')" />
                <BaseInput v-model="form.data.email" type="email" :label="`${$t('auth.email')} (${$t('common.optional')})`" :error="form.errors.email" autocomplete="email" @blur="form.validateField('email')" />
                <BaseInput v-model="form.data.phone" type="tel" inputmode="numeric" maxlength="14" :label="$t('auth.phone')" :error="form.errors.phone" autocomplete="tel" required @blur="form.validateField('phone')" />
                <BaseInput v-model="form.data.password" type="password" :label="$t('auth.password')" :error="form.errors.password" :hint="$t('auth.passwordHint')" autocomplete="new-password" required @blur="form.validateField('password')" />
                <BaseInput v-model="form.data.password_confirmation" type="password" :label="$t('auth.confirmPassword')" :error="form.errors.password_confirmation" autocomplete="new-password" required @blur="form.validateField('password_confirmation')" />
                <button type="submit" class="btn-primary py-3 sm:col-span-2" :disabled="form.submitting">{{ form.submitting ? $t('common.loading') : $t('auth.createAccount') }}</button>
            </form>

            <p class="mt-6 text-center text-sm text-stone-600">
                {{ $t('auth.haveAccount') }}
                <RouterLink :to="{ name: 'login', query: route.query }" class="font-semibold text-brand-600 hover:underline">{{ $t('auth.signIn') }}</RouterLink>
            </p>
        </div>
    </div>
</template>
