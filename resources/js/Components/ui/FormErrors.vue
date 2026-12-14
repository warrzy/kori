<script setup lang="ts">
/** Erreurs métier non rattachées à un champ visible (ex. « register », « session », « member »). */
defineProps<{ errors: Partial<Record<string, string>>; keys: string[] }>();
</script>

<template>
    <template v-for="key in keys" :key="key">
        <p
            v-if="errors[key]"
            class="rounded-lg bg-red-50 p-3 text-sm text-red-800 ring-1 ring-red-200"
            role="alert"
            :data-testid="`error-${key}`"
        >
            {{ errors[key] }}
        </p>
    </template>
</template>
