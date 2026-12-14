<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { CashRegister } from '@/types/cash';
import { Link } from '@inertiajs/vue3';

defineProps<{ registers: CashRegister[]; can: { create: boolean } }>();

const { dateTime } = useFormat();
</script>

<template>
    <AppLayout title="Caisses">
        <PageHeader title="Caisses" subtitle="Vos tiroirs-caisses et leur session en cours.">
            <template #actions>
                <AppButton v-if="can.create" :href="route('cash.registers.create')" data-testid="create-register"
                    >Nouvelle caisse</AppButton
                >
            </template>
        </PageHeader>

        <AppCard v-if="!registers.length">
            <EmptyState
                icon="register"
                title="Aucune caisse"
                :description="
                    can.create ? 'Créez votre première caisse pour commencer.' : 'Aucune caisse ne vous est affectée.'
                "
            />
        </AppCard>

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <Link
                v-for="r in registers"
                :key="r.uuid"
                :href="route('cash.registers.show', r.uuid)"
                class="group rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:ring-brand-500"
                :class="{ 'opacity-70': !r.is_active }"
                :data-testid="`register-${r.code}`"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ r.code }}</p>
                        <p class="truncate text-lg font-semibold text-slate-900 group-hover:text-brand-800">
                            {{ r.name }}
                        </p>
                    </div>
                    <StatusBadge v-if="!r.is_active" tone="neutral" label="Désactivée" />
                    <StatusBadge v-else-if="r.open_session" tone="info" label="Ouverte" />
                    <StatusBadge v-else tone="success" label="Disponible" />
                </div>
                <p class="mt-3 text-sm text-slate-500">Compte SYSCOHADA {{ r.account_code }}</p>
                <p v-if="r.open_session" class="mt-1 text-sm text-slate-700">
                    Ouverte le {{ dateTime(r.open_session.opened_at) }} par {{ r.open_session.opened_by }}
                </p>
                <p v-if="r.cashiers.length" class="mt-1 truncate text-sm text-slate-500">
                    Caissiers : {{ r.cashiers.map((c) => c.name).join(', ') }}
                </p>
            </Link>
        </div>
    </AppLayout>
</template>
