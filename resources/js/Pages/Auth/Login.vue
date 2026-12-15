<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextField from '@/Components/ui/TextField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Building2, ShieldCheck, Wallet } from '@lucide/vue';
import { Link, useForm } from '@inertiajs/vue3';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '', password: '', remember: false });

function submit(): void {
    form.post(route('login.store'), { onFinish: () => form.reset('password') });
}
</script>

<template>
    <GuestLayout title="Connexion" split>
        <div class="grid min-h-screen lg:grid-cols-2">
            <!-- Brand panel — desktop only -->
            <aside
                class="kori-mesh relative hidden overflow-hidden text-white lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16"
            >
                <div class="relative z-10">
                    <div class="flex items-center gap-3 text-2xl font-bold tracking-tight">
                        <span class="grid size-11 place-items-center rounded-xl bg-white/15 text-lg backdrop-blur"
                            >K</span
                        >
                        KORI
                    </div>
                    <p class="mt-2 text-sm font-medium text-brand-100/90">Gestion de caisse</p>
                </div>

                <div class="animate-slide-up relative z-10 max-w-lg">
                    <h1 class="text-3xl font-bold tracking-tight xl:text-4xl">Pilotez vos caisses avec clarté</h1>
                    <p class="mt-4 text-base leading-relaxed text-brand-50/90">
                        Une solution conçue pour les entreprises de l'espace OHADA.
                    </p>
                    <ul class="mt-8 space-y-4 text-sm text-brand-50/85">
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 grid size-8 place-items-center rounded-lg bg-white/10">
                                <Wallet class="size-4" />
                            </span>
                            <span>Sessions, billetage et contrôle des écarts en temps réel.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 grid size-8 place-items-center rounded-lg bg-white/10">
                                <Building2 class="size-4" />
                            </span>
                            <span>Multi-entreprises, rôles et journal d'audit intégrés.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 grid size-8 place-items-center rounded-lg bg-white/10">
                                <ShieldCheck class="size-4" />
                            </span>
                            <span>Traçabilité et isolation des données par entreprise.</span>
                        </li>
                    </ul>
                </div>

                <p class="relative z-10 text-xs text-brand-100/70">© {{ new Date().getFullYear() }} KORI</p>
            </aside>

            <!-- Form first on mobile -->
            <main class="flex flex-col justify-center bg-surface px-4 py-10 sm:px-8 lg:px-12 xl:px-20">
                <div class="animate-fade-in mx-auto w-full max-w-md">
                    <div class="mb-8 flex items-center gap-2.5 lg:hidden">
                        <span
                            class="grid size-10 place-items-center rounded-xl bg-brand-700 text-lg font-bold text-white"
                            >K</span
                        >
                        <div>
                            <p class="text-lg font-bold text-brand-800">KORI</p>
                            <p class="text-xs text-slate-500">Gestion de caisse</p>
                        </div>
                    </div>

                    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Connexion</h2>
                    <p class="mt-1 text-sm text-slate-500">Accédez à la gestion de vos caisses.</p>

                    <p
                        v-if="status"
                        class="mt-5 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200"
                        role="status"
                    >
                        {{ status }}
                    </p>
                    <p
                        v-if="form.errors.email && !form.email"
                        class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-800 ring-1 ring-red-200"
                        role="alert"
                    >
                        {{ form.errors.email }}
                    </p>

                    <form class="mt-6 space-y-4" novalidate @submit.prevent="submit">
                        <TextField
                            id="email"
                            v-model="form.email"
                            label="Adresse e-mail"
                            type="email"
                            inputmode="email"
                            autocomplete="username"
                            required
                            autofocus
                            :error="form.errors.email"
                        />
                        <TextField
                            id="password"
                            v-model="form.password"
                            label="Mot de passe"
                            type="password"
                            autocomplete="current-password"
                            required
                            revealable
                            :error="form.errors.password"
                        />
                        <div class="flex items-center justify-between text-sm">
                            <label class="flex items-center gap-2 text-slate-600">
                                <input
                                    v-model="form.remember"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-brand-700 focus:ring-brand-600"
                                />
                                Rester connecté
                            </label>
                            <Link
                                :href="route('password.request')"
                                class="font-semibold text-brand-700 hover:text-brand-800 hover:underline"
                                >Mot de passe oublié ?</Link
                            >
                        </div>
                        <AppButton type="submit" block size="lg" :loading="form.processing">Se connecter</AppButton>
                    </form>

                    <p class="mt-6 text-center text-sm text-slate-600">
                        Pas encore de compte ?
                        <Link
                            :href="route('register')"
                            class="font-semibold text-brand-700 hover:text-brand-800 hover:underline"
                            >Créer mon entreprise</Link
                        >
                    </p>

                    <p class="mt-8 text-center text-xs text-slate-500 lg:hidden">
                        Une solution conçue pour les entreprises de l'espace OHADA.
                    </p>
                </div>
            </main>
        </div>
    </GuestLayout>
</template>
