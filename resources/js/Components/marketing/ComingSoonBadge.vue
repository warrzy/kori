<script setup lang="ts">
withDefaults(defineProps<{ label?: string }>(), { label: 'À venir' });
</script>

<template>
    <span
        class="inline-flex items-center rounded-md bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200 ring-inset"
    >
        {{ label }}
    </span>
</template>
