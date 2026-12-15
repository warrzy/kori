<script setup lang="ts">
defineProps<{ text: string }>();
</script>

<template>
    <span class="group relative inline-flex">
        <slot />
        <span
            role="tooltip"
            class="pointer-events-none absolute bottom-full left-1/2 z-50 mb-2 -translate-x-1/2 rounded-md bg-slate-900 px-2 py-1 text-xs whitespace-nowrap text-white opacity-0 shadow-lg transition group-focus-within:opacity-100 group-hover:opacity-100"
        >
            {{ text }}
        </span>
    </span>
</template>
