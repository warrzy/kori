<script setup lang="ts">
import FormField from './FormField.vue';

defineProps<{
    id: string;
    label: string;
    options: { value: string; label: string }[];
    error?: string;
    hint?: string;
    required?: boolean;
    disabled?: boolean;
    placeholder?: string;
}>();

const model = defineModel<string | null>({ required: true });
</script>

<template>
    <FormField :id="id" :label="label" :error="error" :hint="hint" :required="required">
        <template #default="{ describedby, invalid }">
            <select
                :id="id"
                v-model="model"
                :name="id"
                :required="required"
                :disabled="disabled"
                :aria-invalid="invalid"
                :aria-describedby="describedby"
                class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-600 focus:ring-brand-600 disabled:bg-slate-100 aria-invalid:border-red-500"
            >
                <option v-if="placeholder" :value="null" disabled>{{ placeholder }}</option>
                <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
        </template>
    </FormField>
</template>
