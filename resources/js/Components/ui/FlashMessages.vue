<script setup lang="ts">
import { CheckCircle2, TriangleAlert, X } from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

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
            class="animate-slide-up flex items-start gap-3 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900 ring-1 ring-emerald-200"
            role="status"
            data-testid="flash-success"
        >
            <CheckCircle2 class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ page.props.flash.success }}</p>
            <button
                type="button"
                class="rounded-md p-0.5 text-emerald-800 hover:bg-emerald-100"
                aria-label="Fermer"
                @click="dismissed = true"
            >
                <X class="size-4" />
            </button>
        </div>
        <div
            v-if="page.props.flash.warning"
            class="animate-slide-up flex items-start gap-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-950 ring-1 ring-amber-200"
            role="status"
            data-testid="flash-warning"
        >
            <TriangleAlert class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ page.props.flash.warning }}</p>
        </div>
        <div
            v-if="page.props.flash.error"
            class="animate-slide-up flex items-start gap-3 rounded-xl bg-red-50 p-3 text-sm text-red-900 ring-1 ring-red-200"
            role="alert"
        >
            <TriangleAlert class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ page.props.flash.error }}</p>
        </div>
    </div>
</template>
