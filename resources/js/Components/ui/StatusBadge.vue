<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ tone: 'success' | 'warning' | 'danger' | 'neutral' | 'info'; label: string }>();

const classes = computed(
    () =>
        ({
            success: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            warning: 'bg-amber-50 text-amber-800 ring-amber-600/20',
            danger: 'bg-red-50 text-red-700 ring-red-600/20',
            neutral: 'bg-slate-100 text-slate-700 ring-slate-500/20',
            info: 'bg-sky-50 text-sky-700 ring-sky-600/20',
        })[props.tone],
);
</script>

<template>
    <span
        :class="classes"
        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
    >
        {{ label }}
    </span>
</template>
