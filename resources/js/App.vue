<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import AppHeader from '@/components/layout/AppHeader.vue';
import AppFooter from '@/components/layout/AppFooter.vue';
import ToastContainer from '@/components/ui/ToastContainer.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import SocialRail from '@/components/layout/SocialRail.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import { useAuth } from '@/stores/auth';

const route = useRoute();
const auth = useAuth();
const isAdmin = computed(() => route.matched.some((r) => r.meta.layout === 'admin'));
</script>

<template>
    <LoadingSpinner v-if="!auth.ready" block class="min-h-screen items-center" />
    <template v-else-if="isAdmin">
        <RouterView />
    </template>
    <div v-else class="flex min-h-screen flex-col">
        <AppHeader />
        <main class="flex-1">
            <RouterView />
        </main>
        <AppFooter />
        <SocialRail />
    </div>
    <ToastContainer />
    <ConfirmDialog />
</template>

