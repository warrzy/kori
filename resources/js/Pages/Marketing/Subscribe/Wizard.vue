<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextField from '@/Components/ui/TextField.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface PlanCard {
    code: string;
    name: string;
    description: string | null;
    monthly_label: string;
    yearly_label: string;
}
interface StepMeta {
    step: number;
    title: string;
    description: string;
}
interface Intent {
    uuid: string;
    current_step: number;
    total_steps: number;
    plan_code: string | null;
    billing_cycle: string | null;
    data: Record<string, unknown>;
    status: string;
    email: string | null;
    company_name: string | null;
}
interface NavLink {
    label: string;
    href: string;
}
interface Seo {
    title: string;
    description: string;
    noindex: boolean;
}

const props = defineProps<{
    nav: NavLink[];
    seo: Seo;
    intent: Intent;
    plans: PlanCard[];
    steps: StepMeta[];
    paymentNotice: string;
}>();

const step = computed(() => Math.min(props.intent.current_step, props.intent.total_steps));
const done = computed(() => props.intent.status === 'submitted');

const form = useForm({
    step: step.value,
    acknowledged: false,
    plan_code: (props.intent.plan_code as string) || '',
    billing_cycle: (props.intent.billing_cycle as string) || 'monthly',
    company_name: (props.intent.data.company_name as string) || props.intent.company_name || '',
    country: (props.intent.data.country as string) || '',
    city: (props.intent.data.city as string) || '',
    name: (props.intent.data.name as string) || '',
    email: (props.intent.email as string) || (props.intent.data.email as string) || '',
    phone: (props.intent.data.phone as string) || '',
    admin_name: (props.intent.data.admin_name as string) || '',
    admin_email: (props.intent.data.admin_email as string) || '',
    registers_needed: Number(props.intent.data.registers_needed || 1),
    users_needed: Number(props.intent.data.users_needed || 1),
    confirmed: false,
    finalize: false,
});

function go(nextStep: number): void {
    form.step = nextStep;
    form.post(route('marketing.subscribe.store', props.intent.uuid), { preserveScroll: true });
}
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="true"
        :nav="nav"
        canonical="/souscription"
    >
        <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:py-14">
            <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Souscription</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Parcours en 9 étapes</h1>
            <p class="mt-2 text-sm text-slate-600">{{ paymentNotice }}</p>

            <ol class="mt-8 flex flex-wrap gap-2" aria-label="Progression">
                <li
                    v-for="s in steps"
                    :key="s.step"
                    class="flex size-8 items-center justify-center rounded-full text-xs font-bold"
                    :class="s.step <= step ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-500'"
                    :aria-current="s.step === step ? 'step' : undefined"
                >
                    {{ s.step }}
                </li>
            </ol>
            <p class="mt-3 text-sm font-medium text-slate-800">
                Étape {{ step }} — {{ steps.find((s) => s.step === step)?.title }}
            </p>

            <div v-if="done" class="mt-8 rounded-2xl bg-brand-50 p-6 ring-1 ring-brand-200">
                <h2 class="text-xl font-bold text-brand-900">Demande enregistrée</h2>
                <p class="mt-2 text-sm text-brand-800">
                    Merci. Aucun paiement n'a été effectué. Notre équipe vous recontactera à
                    {{ intent.email || "l'adresse indiquée" }}.
                </p>
                <p class="mt-2 text-xs text-brand-700">Référence : {{ intent.uuid }}</p>
                <AppButton class="mt-6" href="/">Retour à l'accueil</AppButton>
            </div>

            <form v-else class="mt-8 space-y-5 rounded-2xl bg-white p-6 ring-1 ring-slate-200" @submit.prevent>
                <!-- Étape 1 -->
                <div v-if="step === 1" class="space-y-4">
                    <p class="text-sm text-slate-600">
                        Ce parcours prépare votre souscription. Vous choisirez une offre, renseignerez votre entreprise,
                        puis validerez un récapitulatif. <strong>Pas de paiement en ligne</strong> à ce stade.
                    </p>
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="form.acknowledged" type="checkbox" class="mt-1 rounded border-slate-300" />
                        Je comprends qu'aucun paiement ne sera débité pendant ce parcours.
                    </label>
                    <p v-if="form.errors.acknowledged" class="text-sm text-red-600">{{ form.errors.acknowledged }}</p>
                    <AppButton :loading="form.processing" @click="go(1)">Continuer</AppButton>
                </div>

                <!-- Étape 2 -->
                <div v-else-if="step === 2" class="space-y-4">
                    <fieldset class="space-y-3">
                        <legend class="text-sm font-semibold text-slate-900">Choisissez une offre</legend>
                        <label
                            v-for="plan in plans"
                            :key="plan.code"
                            class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-slate-200 has-[:checked]:ring-2 has-[:checked]:ring-brand-600"
                        >
                            <input v-model="form.plan_code" type="radio" :value="plan.code" class="mt-1" />
                            <span>
                                <span class="block font-semibold">{{ plan.name }}</span>
                                <span class="block text-sm text-slate-500">{{ plan.description }}</span>
                                <span class="mt-1 block text-sm font-medium text-brand-800">{{
                                    plan.monthly_label
                                }}</span>
                            </span>
                        </label>
                    </fieldset>
                    <p v-if="form.errors.plan_code" class="text-sm text-red-600">{{ form.errors.plan_code }}</p>
                    <AppButton :loading="form.processing" @click="go(2)">Continuer</AppButton>
                </div>

                <!-- Étape 3 -->
                <div v-else-if="step === 3" class="space-y-4">
                    <fieldset class="space-y-3">
                        <legend class="text-sm font-semibold">Période souhaitée</legend>
                        <label class="flex items-center gap-2 text-sm">
                            <input v-model="form.billing_cycle" type="radio" value="monthly" /> Mensuelle
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input v-model="form.billing_cycle" type="radio" value="yearly" /> Annuelle
                        </label>
                    </fieldset>
                    <p class="text-xs text-slate-500">Indication uniquement — facturation hors ligne pour l'instant.</p>
                    <AppButton :loading="form.processing" @click="go(3)">Continuer</AppButton>
                </div>

                <!-- Étape 4 -->
                <div v-else-if="step === 4" class="space-y-4">
                    <TextField
                        id="company_name"
                        v-model="form.company_name"
                        label="Raison sociale"
                        required
                        :error="form.errors.company_name"
                    />
                    <TextField id="country" v-model="form.country" label="Pays" required :error="form.errors.country" />
                    <TextField id="city" v-model="form.city" label="Ville" :error="form.errors.city" />
                    <AppButton :loading="form.processing" @click="go(4)">Continuer</AppButton>
                </div>

                <!-- Étape 5 -->
                <div v-else-if="step === 5" class="space-y-4">
                    <TextField
                        id="name"
                        v-model="form.name"
                        label="Nom du contact"
                        required
                        :error="form.errors.name"
                    />
                    <TextField
                        id="email"
                        v-model="form.email"
                        label="E-mail"
                        type="email"
                        required
                        :error="form.errors.email"
                    />
                    <TextField id="phone" v-model="form.phone" label="Téléphone" :error="form.errors.phone" />
                    <AppButton :loading="form.processing" @click="go(5)">Continuer</AppButton>
                </div>

                <!-- Étape 6 -->
                <div v-else-if="step === 6" class="space-y-4">
                    <TextField
                        id="admin_name"
                        v-model="form.admin_name"
                        label="Nom de l'administrateur"
                        required
                        :error="form.errors.admin_name"
                    />
                    <TextField
                        id="admin_email"
                        v-model="form.admin_email"
                        label="E-mail administrateur"
                        type="email"
                        required
                        :error="form.errors.admin_email"
                    />
                    <AppButton :loading="form.processing" @click="go(6)">Continuer</AppButton>
                </div>

                <!-- Étape 7 -->
                <div v-else-if="step === 7" class="space-y-4">
                    <TextField
                        id="registers_needed"
                        v-model.number="form.registers_needed"
                        label="Nombre de caisses prévu"
                        type="number"
                        required
                        :error="form.errors.registers_needed"
                    />
                    <TextField
                        id="users_needed"
                        v-model.number="form.users_needed"
                        label="Nombre d'utilisateurs prévu"
                        type="number"
                        required
                        :error="form.errors.users_needed"
                    />
                    <AppButton :loading="form.processing" @click="go(7)">Continuer</AppButton>
                </div>

                <!-- Étape 8 -->
                <div v-else-if="step === 8" class="space-y-4">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Offre</dt>
                            <dd class="font-medium">{{ intent.plan_code || form.plan_code }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Période</dt>
                            <dd class="font-medium">
                                {{ form.billing_cycle === 'yearly' ? 'Annuelle' : 'Mensuelle' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Entreprise</dt>
                            <dd class="font-medium">{{ form.company_name }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Contact</dt>
                            <dd class="font-medium">{{ form.email }}</dd>
                        </div>
                    </dl>
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="form.confirmed" type="checkbox" class="mt-1 rounded border-slate-300" />
                        Je confirme l'exactitude de ces informations.
                    </label>
                    <p v-if="form.errors.confirmed" class="text-sm text-red-600">{{ form.errors.confirmed }}</p>
                    <AppButton :loading="form.processing" @click="go(8)">Continuer</AppButton>
                </div>

                <!-- Étape 9 -->
                <div v-else class="space-y-4">
                    <p class="text-sm text-slate-600">
                        En envoyant cette demande, vous sollicitez l'ouverture d'un compte KORI CAISSE.
                        <strong>Aucun paiement ne sera réalisé en ligne.</strong>
                    </p>
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="form.finalize" type="checkbox" class="mt-1 rounded border-slate-300" />
                        J'envoie ma demande de souscription.
                    </label>
                    <p v-if="form.errors.finalize" class="text-sm text-red-600">{{ form.errors.finalize }}</p>
                    <AppButton :loading="form.processing" @click="go(9)">Envoyer la demande</AppButton>
                </div>
            </form>
        </section>
    </MarketingLayout>
</template>
