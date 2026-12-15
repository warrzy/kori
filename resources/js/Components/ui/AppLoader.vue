<script setup lang="ts">
withDefaults(defineProps<{ label?: string; size?: 'sm' | 'md' }>(), {
    label: 'Chargement…',
    size: 'md',
});
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-3 py-10 text-slate-500" role="status">
        <svg
            class="animate-spin text-brand-700"
            :class="size === 'sm' ? 'size-5' : 'size-8'"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
        </svg>
        <span class="text-sm">{{ label }}</span>
    </div>
</template>
