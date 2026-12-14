<script setup lang="ts">
import AppIcon from './AppIcon.vue';
import type { IconName } from './icons';

defineProps<{ icon: IconName; title: string; description?: string }>();
</script>

<template>
    <div class="flex flex-col items-center px-4 py-10 text-center">
        <div class="mb-3 rounded-full bg-brand-50 p-3 text-brand-700"><AppIcon :name="icon" class="size-6" /></div>
        <p class="font-semibold text-slate-900">{{ title }}</p>
        <p v-if="description" class="mt-1 max-w-sm text-sm text-slate-500">{{ description }}</p>
        <div class="mt-4"><slot /></div>
    </div>
</template>
