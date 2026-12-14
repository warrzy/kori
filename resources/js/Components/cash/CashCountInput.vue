<script setup lang="ts">
import { denominationLabel, denominationsTotal, formatMoney, parseMoneyInput } from '@/composables/money';
import type { CurrencyCode } from '@/types';
import { computed, ref, watch } from 'vue';

/**
 * Saisie du comptage (R-SES-02, R-SES-11) : montant direct ou billetage détaillé.
 * Émet toujours un montant en unités mineures entières.
 */
const props = defineProps<{
    denominations: Record<string, number>;
    currency: CurrencyCode;
    error?: string;
}>();

const amount = defineModel<number | null>('amount', { required: true });
const quantities = defineModel<Record<string, number>>('quantities', { required: true });

const mode = ref<'detail' | 'total'>('detail');
const rawTotal = ref(amount.value !== null ? String(amount.value) : '');

const detailTotal = computed(() => denominationsTotal(props.denominations, quantities.value));

watch(
    [mode, detailTotal, rawTotal],
    () => {
        if (mode.value === 'detail') {
            amount.value = detailTotal.value;
        } else {
            amount.value = parseMoneyInput(rawTotal.value, props.currency);
        }
    },
    { immediate: true },
);

function setQuantity(key: string, value: string): void {
    const parsed = Number.parseInt(value, 10);
    const next = { ...quantities.value };
    if (Number.isNaN(parsed) || parsed <= 0) {
        delete next[key];
    } else {
        next[key] = Math.min(parsed, 100_000);
    }
    quantities.value = next;
}

function switchMode(next: 'detail' | 'total'): void {
    mode.value = next;
    if (next === 'total') {
        quantities.value = {};
    }
}

const notes = computed(() => Object.entries(props.denominations).filter(([key]) => key.startsWith('note_')));
const coins = computed(() => Object.entries(props.denominations).filter(([key]) => key.startsWith('coin_')));
</script>

<template>
    <div>
        <div class="mb-4 inline-flex rounded-lg bg-slate-100 p-1" role="tablist" aria-label="Mode de comptage">
            <button
                type="button"
                role="tab"
                :aria-selected="mode === 'detail'"
                class="rounded-md px-3 py-1.5 text-sm font-medium"
                :class="mode === 'detail' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'"
                data-testid="mode-detail"
                @click="switchMode('detail')"
            >
                Billetage
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="mode === 'total'"
                class="rounded-md px-3 py-1.5 text-sm font-medium"
                :class="mode === 'total' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'"
                data-testid="mode-total"
                @click="switchMode('total')"
            >
                Montant global
            </button>
        </div>

        <div v-if="mode === 'detail'" class="grid gap-6 md:grid-cols-2">
            <fieldset
                v-for="group in [
                    { title: 'Billets', items: notes },
                    { title: 'Pièces', items: coins },
                ]"
                :key="group.title"
            >
                <template v-if="group.items.length">
                    <legend class="mb-2 text-sm font-semibold text-slate-900">{{ group.title }}</legend>
                    <div class="space-y-2">
                        <div v-for="[key, value] in group.items" :key="key" class="flex items-center gap-3">
                            <label :for="`qty-${key}`" class="w-36 shrink-0 text-sm text-slate-700">{{
                                denominationLabel(key, value, currency)
                            }}</label>
                            <input
                                :id="`qty-${key}`"
                                type="number"
                                min="0"
                                max="100000"
                                step="1"
                                inputmode="numeric"
                                :value="quantities[key] ?? ''"
                                placeholder="0"
                                class="w-24 rounded-lg border-slate-300 text-right text-sm focus:border-brand-600 focus:ring-brand-600"
                                :data-testid="`qty-${key}`"
                                @input="setQuantity(key, ($event.target as HTMLInputElement).value)"
                            />
                            <span class="ml-auto text-sm text-slate-500 tabular">{{
                                formatMoney(value * (quantities[key] ?? 0), currency)
                            }}</span>
                        </div>
                    </div>
                </template>
            </fieldset>
        </div>

        <div v-else class="max-w-xs">
            <label for="count-total" class="mb-1.5 block text-sm font-medium text-slate-700">Montant compté</label>
            <input
                id="count-total"
                v-model="rawTotal"
                type="text"
                inputmode="decimal"
                autocomplete="off"
                class="block w-full rounded-lg border-slate-300 text-right text-lg focus:border-brand-600 focus:ring-brand-600"
                data-testid="count-total"
            />
        </div>

        <div class="mt-5 flex items-center justify-between rounded-lg bg-brand-50 px-4 py-3">
            <span class="text-sm font-medium text-brand-900">Total compté</span>
            <span class="text-xl font-bold text-brand-900 tabular" data-testid="counted-total">{{
                amount === null ? '—' : formatMoney(amount, currency)
            }}</span>
        </div>
        <p v-if="error" class="mt-2 text-sm text-red-600" role="alert">{{ error }}</p>
    </div>
</template>
