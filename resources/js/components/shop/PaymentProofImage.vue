<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import AppIcon from '@/components/ui/AppIcon.vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';

/**
 * Thumbnail + full-size viewer for a private UPI screenshot. The file needs the
 * auth header, so it is fetched as a Blob and shown through an object URL.
 */
const props = defineProps({
    load: { type: Function, required: true }, // () => Promise<Blob>
    title: { type: String, default: '' },
});

const url = ref(null);
const failed = ref(false);
const open = ref(false);

onMounted(async () => {
    try {
        url.value = URL.createObjectURL(await props.load());
    } catch {
        failed.value = true;
    }
});
onBeforeUnmount(() => url.value && URL.revokeObjectURL(url.value));
</script>

<template>
    <div>
        <p v-if="failed" class="flex items-center gap-1.5 text-sm text-red-600"><AppIcon name="alert" :size="16" /> {{ $t('upi.proofMissing') }}</p>
        <button
            v-else
            type="button"
            class="group relative block h-44 w-32 overflow-hidden rounded-xl border border-stone-200 bg-stone-100"
            :aria-label="$t('upi.viewProof')"
            :disabled="!url"
            @click="open = true"
        >
            <img v-if="url" :src="url" alt="" class="h-full w-full object-cover object-top" />
            <span v-else class="absolute inset-0 animate-pulse bg-stone-200" />
            <span class="absolute inset-x-0 bottom-0 flex items-center justify-center gap-1 bg-ink/70 py-1 text-xs font-semibold text-white opacity-90 group-hover:opacity-100">
                <AppIcon name="eye" :size="12" /> {{ $t('upi.viewProof') }}
            </span>
        </button>

        <ModalDialog :open="open" :title="title || $t('upi.proof')" size="lg" @close="open = false">
            <img :src="url" alt="" class="mx-auto max-h-[70vh] w-auto rounded-lg" />
            <template #footer>
                <a :href="url" target="_blank" rel="noopener" class="btn-outline btn-sm"><AppIcon name="eye" :size="14" /> {{ $t('upi.openFull') }}</a>
                <button type="button" class="btn-primary btn-sm" @click="open = false">{{ $t('common.close') }}</button>
            </template>
        </ModalDialog>
    </div>
</template>
