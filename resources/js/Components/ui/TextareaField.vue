<script setup lang="ts">
import FormField from './FormField.vue';

withDefaults(
    defineProps<{ id: string; label: string; error?: string; hint?: string; required?: boolean; rows?: number }>(),
    { rows: 3 },
);

const model = defineModel<string | null>({ required: true });
</script>

<template>
    <FormField :id="id" :label="label" :error="error" :hint="hint" :required="required">
        <template #default="{ describedby, invalid }">
            <textarea
                :id="id"
                v-model="model"
                :name="id"
                :rows="rows"
                :required="required"
                :aria-invalid="invalid"
                :aria-describedby="describedby"
                class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-600 focus:ring-brand-600 aria-invalid:border-red-500"
            />
        </template>
    </FormField>
</template>
