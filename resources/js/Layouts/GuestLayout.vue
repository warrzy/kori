<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string; subtitle?: string; wide?: boolean; split?: boolean }>();
</script>

<template>
    <Head :title="title" />

    <!-- Mode split (login desktop) : géré par la page elle-même -->
    <div v-if="split" class="min-h-screen">
        <slot />
    </div>

    <!-- Mode carte centrée (inscription, reset…) -->
    <div v-else class="kori-grid-fade flex min-h-screen flex-col items-center justify-center bg-surface px-4 py-10">
        <div class="animate-fade-in mb-6 flex items-center gap-2.5 text-2xl font-bold tracking-tight text-brand-800">
            <span
                class="grid size-10 place-items-center rounded-xl bg-brand-700 text-lg text-white shadow-sm shadow-brand-900/20"
                >K</span
            >
            KORI
        </div>
        <div
            class="animate-slide-up w-full rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200/80 sm:p-8"
            :class="wide ? 'max-w-xl' : 'max-w-md'"
        >
            <h1 class="text-xl font-bold text-slate-900">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-slate-500">{{ subtitle }}</p>
            <div class="mt-6"><slot /></div>
        </div>
        <p class="mt-6 text-center text-xs text-slate-500">
            Une solution conçue pour les entreprises de l'espace OHADA.
        </p>
    </div>
</template>
