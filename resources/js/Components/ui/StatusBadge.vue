<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    tone: 'success' | 'warning' | 'danger' | 'neutral' | 'info';
    label: string;
}>();

const classes = computed(
    () =>
        ({
            success: 'bg-emerald-50 text-emerald-800 ring-emerald-600/15',
            warning: 'bg-amber-50 text-amber-900 ring-amber-600/15',
            danger: 'bg-red-50 text-red-800 ring-red-600/15',
            neutral: 'bg-slate-100 text-slate-700 ring-slate-500/15',
            info: 'bg-sky-50 text-sky-800 ring-sky-600/15',
        })[props.tone],
);
</script>

<template>
    <span
        :class="classes"
        class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold ring-1 ring-inset"
    >
        <span class="size-1.5 rounded-full bg-current opacity-70" aria-hidden="true" />
        {{ label }}
    </span>
</template>
