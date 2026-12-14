<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>();
</script>

<template>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <slot name="breadcrumb" />
            <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-slate-500">{{ subtitle }}</p>
        </div>
        <div class="flex flex-wrap gap-2"><slot name="actions" /></div>
    </div>
</template>
