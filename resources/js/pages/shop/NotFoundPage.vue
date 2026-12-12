<script setup>
import EmptyState from '@/components/ui/EmptyState.vue';
</script>

<template>
    <div class="container-page py-16">
        <EmptyState icon="search" :title="$t('notFound.title')" :text="$t('notFound.text')">
            <RouterLink :to="{ name: 'home' }" class="btn-primary">{{ $t('notFound.home') }}</RouterLink>
        </EmptyState>
    </div>
</template>
