<script setup lang="ts">
import { Eye, EyeOff } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormField from './FormField.vue';

const props = withDefaults(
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
        /** Affiche un bouton œil pour type password. */
        revealable?: boolean;
    }>(),
    { type: 'text' },
);

const model = defineModel<string | number | null>({ required: true });
const revealed = ref(false);

const inputType = computed(() => {
    if (props.revealable && props.type === 'password') {
        return revealed.value ? 'text' : 'password';
    }
    return props.type;
});
</script>

<template>
    <FormField :id="id" :label="label" :error="error" :hint="hint" :required="required">
        <template #default="{ describedby, invalid }">
            <div class="relative">
                <input
                    :id="id"
                    v-model="model"
                    :name="id"
                    :type="inputType"
                    :required="required"
                    :autocomplete="autocomplete"
                    :inputmode="inputmode"
                    :placeholder="placeholder"
                    :maxlength="maxlength"
                    :autofocus="autofocus"
                    :disabled="disabled"
                    :aria-invalid="invalid"
                    :aria-describedby="describedby"
                    class="block w-full rounded-lg border-slate-300 text-sm shadow-sm transition focus:border-brand-600 focus:ring-brand-600 disabled:bg-slate-100 aria-invalid:border-red-500"
                    :class="revealable && type === 'password' ? 'pr-11' : ''"
                />
                <button
                    v-if="revealable && type === 'password'"
                    type="button"
                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                    :aria-label="revealed ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                    :aria-pressed="revealed"
                    data-testid="toggle-password"
                    @click="revealed = !revealed"
                >
                    <EyeOff v-if="revealed" class="size-4" />
                    <Eye v-else class="size-4" />
                </button>
            </div>
        </template>
    </FormField>
</template>
