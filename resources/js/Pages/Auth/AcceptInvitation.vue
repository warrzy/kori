<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextField from '@/Components/ui/TextField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    token: string;
    invitation: {
        company: string;
        role: string;
        email: string;
        name: string;
        pending: boolean;
        expires_at: string;
    };
    accountExists: boolean;
    signedInAs?: string | null;
}>();

const form = useForm({
    name: props.invitation.name || '',
    password: '',
    password_confirmation: '',
});

const expiresLabel = computed(() => {
    try {
        return new Intl.DateTimeFormat('fr-FR', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date(props.invitation.expires_at));
    } catch {
        return props.invitation.expires_at;
    }
});

const canAcceptExisting = computed(
    () =>
        props.accountExists &&
        props.signedInAs !== null &&
        props.signedInAs !== undefined &&
        props.signedInAs.toLowerCase() === props.invitation.email.toLowerCase(),
);

function submit(): void {
    form.post(route('invitations.accept', props.token), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <GuestLayout
        title="Invitation"
        :subtitle="`Rejoindre « ${invitation.company} » en tant que ${invitation.role}.`"
    >
        <div class="mb-4 space-y-2 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">
            <p>
                <span class="font-medium">E-mail :</span>
                {{ invitation.email }}
            </p>
            <p>
                <span class="font-medium">Expire le :</span>
                {{ expiresLabel }}
            </p>
        </div>

        <p
            v-if="!invitation.pending"
            class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900"
            role="status"
        >
            Cette invitation a expiré ou a déjà été utilisée.
        </p>

        <template v-else-if="accountExists">
            <p v-if="canAcceptExisting" class="mb-4 text-sm text-slate-600">
                Vous êtes connecté en tant que {{ signedInAs }}. Confirmez pour rejoindre l’entreprise.
            </p>
            <p v-else class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900" role="status">
                Un compte existe déjà pour cette adresse. Connectez-vous avec
                <strong>{{ invitation.email }}</strong>
                puis rouvrez ce lien.
            </p>
            <form v-if="canAcceptExisting" class="space-y-4" novalidate @submit.prevent="submit">
                <AppButton type="submit" class="w-full" :disabled="form.processing" data-testid="accept-invitation">
                    Accepter l’invitation
                </AppButton>
            </form>
            <p v-else class="mt-4 text-center text-sm">
                <Link :href="route('login')" class="font-medium text-teal-700 hover:underline">Se connecter</Link>
            </p>
        </template>

        <form v-else class="space-y-4" novalidate @submit.prevent="submit">
            <TextField
                id="name"
                v-model="form.name"
                label="Nom complet"
                required
                autocomplete="name"
                autofocus
                :error="form.errors.name"
            />
            <TextField
                id="password"
                v-model="form.password"
                label="Mot de passe"
                type="password"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            />
            <TextField
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirmation du mot de passe"
                type="password"
                autocomplete="new-password"
                required
                :error="form.errors.password_confirmation"
            />
            <AppButton type="submit" class="w-full" :disabled="form.processing" data-testid="accept-invitation">
                Créer mon compte et rejoindre
            </AppButton>
        </form>
    </GuestLayout>
</template>
