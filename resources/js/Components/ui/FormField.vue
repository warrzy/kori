<script setup lang="ts">
/** Enveloppe accessible : libellé, aide et message d'erreur reliés au champ. */
defineProps<{ id: string; label: string; error?: string; hint?: string; required?: boolean }>();
</script>

<template>
    <div>
        <label :for="id" class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ label }}<span v-if="required" class="text-red-600" aria-hidden="true"> *</span>
        </label>
        <slot :describedby="error ? `${id}-error` : hint ? `${id}-hint` : undefined" :invalid="!!error" />
        <p v-if="error" :id="`${id}-error`" class="mt-1.5 text-sm text-red-600" role="alert">{{ error }}</p>
        <p v-else-if="hint" :id="`${id}-hint`" class="mt-1.5 text-sm text-slate-500">{{ hint }}</p>
    </div>
</template>
