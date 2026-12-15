<script setup lang="ts">
defineProps<{ title?: string; description?: string; padded?: boolean; flush?: boolean }>();
</script>

<template>
    <section class="rounded-xl bg-white shadow-sm ring-1 ring-slate-200/80">
        <header
            v-if="title || $slots.actions"
            class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5"
        >
            <div class="min-w-0">
                <h2 v-if="title" class="text-sm font-semibold text-slate-900 sm:text-base">{{ title }}</h2>
                <p v-if="description" class="mt-0.5 text-sm text-slate-500">{{ description }}</p>
            </div>
            <div class="flex flex-wrap gap-2"><slot name="actions" /></div>
        </header>
        <div :class="flush ? '' : 'px-4 py-3.5 sm:px-5 sm:py-4'"><slot /></div>
    </section>
</template>
