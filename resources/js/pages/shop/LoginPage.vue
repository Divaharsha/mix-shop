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
const { t } = useI18n();
const auth = useAuth();
const toast = useToast();

const form = useForm({ login: '', password: '' }, {
    login: [rules.required(), rules.maxLength(150)],
    password: [rules.required()],
});

async function submit() {
    const { ok, result } = await form.submit((data) => auth.login(data));
    if (!ok) return;
    toast.success(t('auth.welcome', { name: result.name }));
    const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') ? route.query.redirect : null;
    router.replace(redirect || (result.role === 'admin' ? { name: 'admin' } : { name: 'account' }));
}
</script>

<template>
    <div class="container-page flex justify-center py-12">
        <div class="card w-full max-w-md p-8">
            <img src="/images/logo.png" alt="Mathi" class="mx-auto h-20 w-auto" />
            <h1 class="mt-4 text-center text-2xl font-bold">{{ $t('auth.loginTitle') }}</h1>
            <p class="mt-1 text-center text-sm text-stone-500">{{ $t('auth.loginSubtitle') }}</p>

            <form class="mt-8 space-y-4" novalidate @submit.prevent="submit">
                <BaseInput v-model="form.data.login" :label="$t('auth.loginField')" :error="form.errors.login" autocomplete="username" required autofocus @blur="form.validateField('login')" />
                <BaseInput v-model="form.data.password" type="password" :label="$t('auth.password')" :error="form.errors.password" autocomplete="current-password" required />
                <button type="submit" class="btn-primary w-full py-3" :disabled="form.submitting">{{ form.submitting ? $t('common.loading') : $t('auth.signIn') }}</button>
            </form>

            <p class="mt-6 text-center text-sm text-stone-600">
                {{ $t('auth.noAccount') }}
                <RouterLink :to="{ name: 'register', query: route.query }" class="font-semibold text-brand-600 hover:underline">{{ $t('auth.createAccount') }}</RouterLink>
            </p>
        </div>
    </div>
</template>
