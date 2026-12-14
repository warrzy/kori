<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string; subtitle?: string; wide?: boolean }>();
</script>

<template>
    <Head :title="title" />
    <div
        class="flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-brand-50 to-slate-50 px-4 py-10"
    >
        <div class="mb-6 flex items-center gap-2 text-2xl font-bold text-brand-800">
            <span class="grid size-10 place-items-center rounded-xl bg-brand-700 text-white">K</span> KORI
        </div>
        <div
            class="w-full rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8"
            :class="wide ? 'max-w-xl' : 'max-w-md'"
        >
            <h1 class="text-xl font-bold text-slate-900">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-slate-500">{{ subtitle }}</p>
            <div class="mt-6"><slot /></div>
        </div>
        <p class="mt-6 text-center text-xs text-slate-500">Gestion de caisse conforme SYSCOHADA · Espace OHADA</p>
    </div>
</template>
