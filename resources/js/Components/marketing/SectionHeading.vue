<script setup lang="ts">
defineProps<{
    eyebrow?: string;
    title: string;
    subtitle?: string;
}>();
</script>

<template>
    <div class="mx-auto max-w-2xl text-center">
        <p v-if="eyebrow" class="text-sm font-semibold tracking-wide text-brand-700 uppercase">{{ eyebrow }}</p>
        <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ title }}</h2>
        <p v-if="subtitle" class="mt-3 text-base text-slate-600 sm:text-lg">{{ subtitle }}</p>
    </div>
</template>
