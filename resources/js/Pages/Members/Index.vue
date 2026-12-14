<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Option, RoleValue } from '@/types';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Member {
    uuid: string;
    name: string;
    email: string;
    role: RoleValue;
    role_label: string;
    is_active: boolean;
    is_self: boolean;
    joined_at: string;
}

defineProps<{ members: Member[]; roles: Option<RoleValue>[]; can: { manage: boolean } }>();

const page = usePage();
const { date } = useFormat();
const showAdd = ref(false);
const form = useForm<{ name: string; email: string; role: string | null; password: string }>({
    name: '',
    email: '',
    role: 'cashier',
    password: '',
});

function addMember(): void {
    form.post(route('members.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showAdd.value = false;
        },
    });
}

function changeRole(member: Member, event: Event): void {
    const role = (event.target as HTMLSelectElement).value;
    router.patch(route('members.role', member.uuid), { role }, { preserveScroll: true });
}

function toggle(member: Member): void {
    const message = member.is_active
        ? `Désactiver l'accès de ${member.name} ? Ses sessions passées sont conservées.`
        : `Réactiver l'accès de ${member.name} ?`;
    if (window.confirm(message)) {
        router.patch(route('members.toggle', member.uuid), { active: !member.is_active }, { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Membres">
        <PageHeader title="Membres" subtitle="Personnes ayant accès à votre entreprise et leur rôle.">
            <template #actions>
                <AppButton v-if="can.manage" data-testid="add-member" @click="showAdd = true"
                    >Ajouter un membre</AppButton
                >
            </template>
        </PageHeader>

        <FormErrors class="mb-4 block" :errors="page.props.errors" :keys="['member', 'role']" />

        <AppCard>
            <ul class="divide-y divide-slate-100">
                <li
                    v-for="member in members"
                    :key="member.uuid"
                    class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between"
                    :data-testid="`member-${member.email}`"
                >
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900">
                            {{ member.name }} <span v-if="member.is_self" class="text-xs text-slate-500">(vous)</span>
                        </p>
                        <p class="truncate text-sm text-slate-500">
                            {{ member.email }} · depuis le {{ date(member.joined_at) }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge v-if="!member.is_active" tone="neutral" label="Désactivé" />
                        <select
                            v-if="can.manage && !member.is_self"
                            :value="member.role"
                            :aria-label="`Rôle de ${member.name}`"
                            class="rounded-lg border-slate-300 py-1.5 text-sm focus:border-brand-600 focus:ring-brand-600"
                            @change="changeRole(member, $event)"
                        >
                            <option v-if="!roles.some((r) => r.value === member.role)" :value="member.role" disabled>
                                {{ member.role_label }}
                            </option>
                            <option v-for="role in roles" :key="role.value" :value="role.value">
                                {{ role.label }}
                            </option>
                        </select>
                        <StatusBadge v-else tone="info" :label="member.role_label" />
                        <AppButton
                            v-if="can.manage && !member.is_self"
                            size="sm"
                            :variant="member.is_active ? 'secondary' : 'primary'"
                            @click="toggle(member)"
                            >{{ member.is_active ? 'Désactiver' : 'Réactiver' }}</AppButton
                        >
                    </div>
                </li>
            </ul>
        </AppCard>

        <AppModal :show="showAdd" title="Ajouter un membre" @close="showAdd = false">
            <form class="space-y-4" novalidate @submit.prevent="addMember">
                <TextField
                    id="member_name"
                    v-model="form.name"
                    label="Nom complet"
                    required
                    :error="form.errors.name"
                />
                <TextField
                    id="member_email"
                    v-model="form.email"
                    label="Adresse e-mail"
                    type="email"
                    required
                    :error="form.errors.email"
                />
                <SelectField
                    id="member_role"
                    v-model="form.role"
                    label="Rôle"
                    :options="roles"
                    required
                    :error="form.errors.role"
                />
                <TextField
                    id="member_password"
                    v-model="form.password"
                    label="Mot de passe provisoire"
                    type="password"
                    autocomplete="new-password"
                    hint="Inutile si la personne possède déjà un compte KORI."
                    :error="form.errors.password"
                />
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" @click="showAdd = false">Annuler</AppButton>
                    <AppButton type="submit" :loading="form.processing">Ajouter</AppButton>
                </div>
            </form>
        </AppModal>
    </AppLayout>
</template>
