<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>();
</script>

<template>
    <div class="mb-5 flex flex-col gap-2.5 sm:mb-6 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <slot name="breadcrumb" />
            <h1 class="truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ title }}</h1>
            <p v-if="subtitle" class="mt-0.5 text-sm text-slate-500">{{ subtitle }}</p>
        </div>
        <div class="flex flex-wrap gap-2"><slot name="actions" /></div>
    </div>
</template>
