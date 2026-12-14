<script setup lang="ts">
import DifferenceAmount from '@/Components/cash/DifferenceAmount.vue';
import SessionStatusBadge from '@/Components/cash/SessionStatusBadge.vue';
import { useFormat } from '@/composables/useFormat';
import type { CashSession } from '@/types/cash';
import { Link } from '@inertiajs/vue3';

defineProps<{ sessions: CashSession[]; showRegister?: boolean }>();

const { dateTime } = useFormat();
</script>

<template>
    <!-- Mobile : cartes -->
    <ul class="divide-y divide-slate-100 md:hidden">
        <li v-for="s in sessions" :key="s.uuid">
            <Link :href="route('cash.sessions.show', s.uuid)" class="block py-3" :data-testid="`session-${s.uuid}`">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-medium text-slate-900">{{ s.reference }}</span>
                    <SessionStatusBadge :status="s.status" :label="s.status_label" />
                </div>
                <div class="mt-1 flex items-center justify-between text-sm text-slate-500">
                    <span>{{ dateTime(s.opened_at) }} · {{ s.opened_by?.name }}</span>
                    <DifferenceAmount :value="s.closing_difference" />
                </div>
            </Link>
        </li>
    </ul>

    <!-- Desktop : tableau -->
    <div class="hidden overflow-x-auto md:block">
        <table class="min-w-full text-sm">
            <thead class="text-left text-xs tracking-wide text-slate-500 uppercase">
                <tr>
                    <th scope="col" class="py-2 pr-4 font-medium">Session</th>
                    <th v-if="showRegister" scope="col" class="py-2 pr-4 font-medium">Caisse</th>
                    <th scope="col" class="py-2 pr-4 font-medium">Ouverture</th>
                    <th scope="col" class="py-2 pr-4 text-right font-medium">Fonds</th>
                    <th scope="col" class="py-2 pr-4 text-right font-medium">Compté</th>
                    <th scope="col" class="py-2 pr-4 text-right font-medium">Écart</th>
                    <th scope="col" class="py-2 font-medium">Statut</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr v-for="s in sessions" :key="s.uuid" class="hover:bg-slate-50">
                    <td class="py-2.5 pr-4">
                        <Link
                            :href="route('cash.sessions.show', s.uuid)"
                            class="font-medium text-brand-700 hover:underline"
                            :data-testid="`session-link-${s.uuid}`"
                            >{{ s.reference }}</Link
                        >
                    </td>
                    <td v-if="showRegister" class="py-2.5 pr-4 text-slate-600">{{ s.register?.name }}</td>
                    <td class="py-2.5 pr-4 text-slate-600">
                        {{ dateTime(s.opened_at) }}<br /><span class="text-xs text-slate-400">{{
                            s.opened_by?.name
                        }}</span>
                    </td>
                    <td class="py-2.5 pr-4 text-right tabular">{{ s.opening_amount.formatted }}</td>
                    <td class="py-2.5 pr-4 text-right tabular">{{ s.closing_counted_amount?.formatted ?? '—' }}</td>
                    <td class="py-2.5 pr-4 text-right"><DifferenceAmount :value="s.closing_difference" /></td>
                    <td class="py-2.5"><SessionStatusBadge :status="s.status" :label="s.status_label" /></td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
