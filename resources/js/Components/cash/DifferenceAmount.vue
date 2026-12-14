<script setup lang="ts">
import { formatMoney } from '@/composables/money';
import type { Money } from '@/types';

/** Écart de caisse : vert si nul, rouge si manquant, ambre si excédent. */
defineProps<{ value: Money | null }>();
</script>

<template>
    <span v-if="!value" class="text-slate-400">—</span>
    <span
        v-else
        class="font-medium tabular"
        :class="value.amount === 0 ? 'text-emerald-700' : value.amount < 0 ? 'text-red-700' : 'text-amber-700'"
        >{{ formatMoney(value.amount, value.currency, { signed: true }) }}</span
    >
</template>
