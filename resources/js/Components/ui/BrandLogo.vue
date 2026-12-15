<script setup lang="ts">
/**
 * Logo KORI CAISSE — point unique pour remplacer la marque (SVG / image plus tard).
 */
withDefaults(
    defineProps<{
        variant?: 'full' | 'mark' | 'wordmark';
        tone?: 'brand' | 'white' | 'ink';
        size?: 'sm' | 'md' | 'lg';
        showTagline?: boolean;
    }>(),
    { variant: 'full', tone: 'brand', size: 'md', showTagline: false },
);

const markSize = { sm: 'size-7 text-xs', md: 'size-9 text-sm', lg: 'size-11 text-lg' };
const wordSize = { sm: 'text-base', md: 'text-lg', lg: 'text-2xl' };
</script>

<template>
    <span
        class="inline-flex items-center gap-2.5 font-bold tracking-tight"
        :class="{
            'text-brand-800': tone === 'brand',
            'text-white': tone === 'white',
            'text-slate-900': tone === 'ink',
        }"
        data-testid="brand-logo"
    >
        <span
            v-if="variant !== 'wordmark'"
            class="grid shrink-0 place-items-center rounded-xl font-bold"
            :class="[
                markSize[size],
                tone === 'white' ? 'bg-white/15 text-white' : 'bg-brand-700 text-white shadow-sm shadow-brand-900/15',
            ]"
            aria-hidden="true"
            >K</span
        >
        <span v-if="variant !== 'mark'" class="min-w-0 leading-tight">
            <span class="block" :class="wordSize[size]">KORI CAISSE</span>
            <span v-if="showTagline" class="block text-xs font-medium opacity-80">Gestion de caisse</span>
        </span>
    </span>
</template>
