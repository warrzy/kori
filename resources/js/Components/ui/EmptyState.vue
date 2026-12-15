<script setup lang="ts">
import type { Component } from 'vue';
import AppIcon from './AppIcon.vue';
import type { IconName } from './icons';

defineProps<{
    icon?: IconName;
    lucide?: Component;
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="animate-fade-in flex flex-col items-center px-4 py-8 text-center">
        <div class="mb-3 rounded-xl bg-brand-50 p-3 text-brand-700 ring-1 ring-brand-100">
            <component :is="lucide" v-if="lucide" class="size-6" aria-hidden="true" />
            <AppIcon v-else-if="icon" :name="icon" class="size-6" />
        </div>
        <p class="font-semibold text-slate-900">{{ title }}</p>
        <p v-if="description" class="mt-1 max-w-md text-sm text-slate-500">{{ description }}</p>
        <div class="mt-4"><slot /></div>
    </div>
</template>
