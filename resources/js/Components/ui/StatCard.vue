<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        label: string;
        value: string;
        hint?: string;
        tone?: 'default' | 'brand' | 'warning' | 'danger';
        icon?: Component;
        testid?: string;
    }>(),
    { tone: 'default' },
);

const toneRing: Record<string, string> = {
    default: 'ring-slate-200/80',
    brand: 'ring-brand-200',
    warning: 'ring-amber-200',
    danger: 'ring-red-200',
};

const toneIcon: Record<string, string> = {
    default: 'bg-slate-100 text-slate-600',
    brand: 'bg-brand-50 text-brand-700',
    warning: 'bg-amber-50 text-amber-700',
    danger: 'bg-red-50 text-red-700',
};
</script>

<template>
    <div class="rounded-xl bg-white p-3.5 shadow-sm ring-1 sm:p-4" :class="toneRing[tone]" :data-testid="testid">
        <div class="flex items-start justify-between gap-2">
            <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ label }}</p>
            <div v-if="icon" class="grid size-8 shrink-0 place-items-center rounded-lg" :class="toneIcon[tone]">
                <component :is="icon" class="size-4" aria-hidden="true" />
            </div>
        </div>
        <p class="mt-1.5 text-xl font-bold tracking-tight text-slate-900 tabular sm:text-2xl">{{ value }}</p>
        <p v-if="hint" class="mt-1 text-xs text-slate-500">{{ hint }}</p>
    </div>
</template>
