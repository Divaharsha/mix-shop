<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import { formatDate } from '@/utils/format';

/** Progress tracker: pending → confirmed → packed → shipped → delivered (or the path to cancelled). */
const props = defineProps({
    status: { type: String, required: true },
    history: { type: Array, default: () => [] },
});
const { locale } = useI18n();
const FLOW = ['pending', 'confirmed', 'packed', 'shipped', 'delivered'];

const latest = (status) => props.history.filter((h) => h.status === status).pop();

const steps = computed(() => {
    const list = props.status === 'cancelled' ? [...new Set(props.history.map((h) => h.status))] : FLOW;
    const reachedIndex = props.status === 'cancelled' ? list.length - 1 : FLOW.indexOf(props.status);
    return list.map((status, i) => ({ status, done: i <= reachedIndex, at: latest(status)?.at, note: latest(status)?.note }));
});
</script>

<template>
    <ol class="relative space-y-5">
        <li v-for="(step, i) in steps" :key="step.status" class="relative flex gap-3">
            <span
                v-if="i < steps.length - 1"
                class="absolute top-7 left-[13px] h-[calc(100%-4px)] w-0.5"
                :class="steps[i + 1].done ? 'bg-leaf-500' : 'bg-stone-200'"
            />
            <span
                class="relative z-10 grid h-7 w-7 shrink-0 place-items-center rounded-full"
                :class="step.status === 'cancelled' ? 'bg-red-500 text-white' : step.done ? 'bg-leaf-500 text-white' : 'bg-stone-200 text-stone-400'"
            >
                <AppIcon :name="step.status === 'cancelled' ? 'x' : 'check'" :size="14" />
            </span>
            <div class="pt-0.5">
                <p class="text-sm font-semibold" :class="step.done ? 'text-ink' : 'text-stone-400'">{{ $t(`status.${step.status}`) }}</p>
                <p v-if="step.at" class="text-xs text-stone-500">{{ formatDate(step.at, locale, true) }}</p>
                <p v-if="step.note && step.done" class="text-xs text-stone-500 italic">{{ step.note }}</p>
            </div>
        </li>
    </ol>
</template>
