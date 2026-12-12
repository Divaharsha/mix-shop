<script setup>
import { onBeforeUnmount, watch } from 'vue';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
    size: { type: String, default: 'md' }, // sm | md | lg
});
const emit = defineEmits(['close']);

const onKey = (e) => e.key === 'Escape' && emit('close');
watch(() => props.open, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
    open ? window.addEventListener('keydown', onKey) : window.removeEventListener('keydown', onKey);
});
onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKey);
});
</script>

<template>
    <Teleport to="body">
        <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
            <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-0 sm:items-center sm:p-4" @click.self="emit('close')">
                <div
                    role="dialog"
                    aria-modal="true"
                    class="max-h-[92vh] w-full overflow-y-auto rounded-t-2xl bg-white shadow-xl sm:rounded-2xl"
                    :class="{ 'sm:max-w-sm': size === 'sm', 'sm:max-w-lg': size === 'md', 'sm:max-w-3xl': size === 'lg' }"
                >
                    <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                        <h3 class="text-lg">{{ title }}</h3>
                        <button type="button" class="btn-ghost -mr-2 p-2" @click="emit('close')"><AppIcon name="x" /></button>
                    </div>
                    <div class="px-5 py-4"><slot /></div>
                    <div v-if="$slots.footer" class="flex justify-end gap-2 border-t border-stone-100 px-5 py-4"><slot name="footer" /></div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
