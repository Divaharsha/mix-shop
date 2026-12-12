<script setup>
import AppIcon from './AppIcon.vue';
import { useToast } from '@/stores/toast';

const toast = useToast();
const styles = {
    success: ['bg-leaf-600', 'check-circle'],
    error: ['bg-red-600', 'alert'],
    info: ['bg-plum-600', 'info'],
};
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end" aria-live="polite">
        <TransitionGroup enter-from-class="translate-y-[-8px] opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
            <div
                v-for="item in toast.items"
                :key="item.id"
                class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl px-4 py-3 text-sm text-white shadow-lg"
                :class="styles[item.type][0]"
                role="status"
            >
                <AppIcon :name="styles[item.type][1]" :size="18" class="mt-0.5" />
                <p class="flex-1">{{ item.message }}</p>
                <button type="button" class="opacity-80 hover:opacity-100" @click="toast.dismiss(item.id)"><AppIcon name="x" :size="16" /></button>
            </div>
        </TransitionGroup>
    </div>
</template>
