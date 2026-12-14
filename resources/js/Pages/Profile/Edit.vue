<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{ profile: { name: string; email: string } }>();

const profileForm = useForm({ name: props.profile.name, email: props.profile.email });
const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });

function updatePassword(): void {
    passwordForm.put(route('profile.password'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => passwordForm.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <AppLayout title="Mon profil">
        <PageHeader title="Mon profil" />
        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Informations">
                <form
                    class="space-y-4"
                    novalidate
                    @submit.prevent="profileForm.patch(route('profile.update'), { preserveScroll: true })"
                >
                    <TextField
                        id="name"
                        v-model="profileForm.name"
                        label="Nom"
                        required
                        :error="profileForm.errors.name"
                    />
                    <TextField
                        id="email"
                        v-model="profileForm.email"
                        label="Adresse e-mail"
                        type="email"
                        required
                        :error="profileForm.errors.email"
                    />
                    <AppButton type="submit" :loading="profileForm.processing">Enregistrer</AppButton>
                </form>
            </AppCard>
            <AppCard title="Mot de passe">
                <form class="space-y-4" novalidate @submit.prevent="updatePassword">
                    <TextField
                        id="current_password"
                        v-model="passwordForm.current_password"
                        label="Mot de passe actuel"
                        type="password"
                        autocomplete="current-password"
                        required
                        :error="passwordForm.errors.current_password"
                    />
                    <TextField
                        id="new_password"
                        v-model="passwordForm.password"
                        label="Nouveau mot de passe"
                        type="password"
                        autocomplete="new-password"
                        required
                        :error="passwordForm.errors.password"
                    />
                    <TextField
                        id="new_password_confirmation"
                        v-model="passwordForm.password_confirmation"
                        label="Confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                    />
                    <AppButton type="submit" :loading="passwordForm.processing">Modifier le mot de passe</AppButton>
                </form>
            </AppCard>
        </div>
    </AppLayout>
</template>
