<script setup lang="ts">
import FormField from './FormField.vue';

withDefaults(
    defineProps<{
        id: string;
        label: string;
        type?: string;
        error?: string;
        hint?: string;
        required?: boolean;
        autocomplete?: string;
        inputmode?: 'text' | 'numeric' | 'decimal' | 'email' | 'tel';
        placeholder?: string;
        maxlength?: number;
        autofocus?: boolean;
        disabled?: boolean;
    }>(),
    { type: 'text' },
);

const model = defineModel<string | number | null>({ required: true });
</script>

<template>
    <FormField :id="id" :label="label" :error="error" :hint="hint" :required="required">
        <template #default="{ describedby, invalid }">
            <input
                :id="id"
                v-model="model"
                :name="id"
                :type="type"
                :required="required"
                :autocomplete="autocomplete"
                :inputmode="inputmode"
                :placeholder="placeholder"
                :maxlength="maxlength"
                :autofocus="autofocus"
                :disabled="disabled"
                :aria-invalid="invalid"
                :aria-describedby="describedby"
                class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-600 focus:ring-brand-600 disabled:bg-slate-100 aria-invalid:border-red-500"
            />
        </template>
    </FormField>
</template>
