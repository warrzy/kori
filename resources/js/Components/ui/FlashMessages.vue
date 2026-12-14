<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';

const page = usePage();
const dismissed = ref(false);

watch(
    () => page.props.flash,
    () => (dismissed.value = false),
    { deep: true },
);
</script>

<template>
    <div v-if="!dismissed" class="space-y-2" aria-live="polite">
        <div
            v-if="page.props.flash.success"
            class="flex items-start gap-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200"
            role="status"
            data-testid="flash-success"
        >
            <AppIcon name="check" class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ page.props.flash.success }}</p>
            <button type="button" class="text-emerald-700" aria-label="Fermer" @click="dismissed = true">
                <AppIcon name="close" class="size-4" />
            </button>
        </div>
        <div
            v-if="page.props.flash.warning"
            class="flex items-start gap-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200"
            role="status"
            data-testid="flash-warning"
        >
            <AppIcon name="alert" class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ page.props.flash.warning }}</p>
        </div>
        <div
            v-if="page.props.flash.error"
            class="flex items-start gap-3 rounded-lg bg-red-50 p-3 text-sm text-red-800 ring-1 ring-red-200"
            role="alert"
        >
            <AppIcon name="alert" class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ page.props.flash.error }}</p>
        </div>
    </div>
</template>
