<script setup lang="ts">
import ComingSoonBadge from '@/Components/marketing/ComingSoonBadge.vue';
import SectionHeading from '@/Components/marketing/SectionHeading.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    Lock,
    MonitorSmartphone,
    Network,
    ShieldCheck,
    Store,
    UtensilsCrossed,
    Users,
    Wallet,
} from '@lucide/vue';
import { ref } from 'vue';

interface PlanCard {
    code: string;
    name: string;
    description: string | null;
    monthly_label: string;
    trial_days: number;
}

interface Faq {
    question: string;
    answer: string;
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
    plans: PlanCard[];
    faqs: Faq[];
    comingSoonLabel: string;
    cms?: {
        excerpt?: string | null;
        body?: { hero_title?: string; hero_subtitle?: string; content?: string };
    } | null;
}>();

const heroTitle = props.cms?.body?.hero_title || "La caisse claire pour l'espace OHADA";
const heroSubtitle =
    props.cms?.body?.hero_subtitle ||
    "KORI CAISSE aide les entreprises d'Afrique de l'Ouest et Centrale à ouvrir, suivre et clôturer leurs caisses avec traçabilité.";
const homeExcerpt = (props.cms?.excerpt || '').trim();
const homeContent = (props.cms?.body?.content || '').trim();

const pillars = [
    {
        icon: Wallet,
        title: 'Sessions et billetage',
        text: 'Ouverture, clôture, écarts justifiés et validation par un responsable distinct.',
        status: 'available' as const,
    },
    {
        icon: Building2,
        title: 'Multi-entreprises',
        text: "Isolation stricte des données, rôles et journal d'audit intégrés.",
        status: 'available' as const,
    },
    {
        icon: ShieldCheck,
        title: 'Référentiel OHADA',
        text: 'Conçu pour SYSCOHADA révisé — montants en unités mineures, devises OHADA.',
        status: 'available' as const,
    },
];

const sectors = [
    {
        icon: Store,
        title: 'Commerce de détail',
        text: 'Boutiques et points de vente qui ont besoin d’une caisse traçable au quotidien.',
    },
    {
        icon: UtensilsCrossed,
        title: 'Services & restauration',
        text: 'Équipes multi-caissiers, horaires variables, besoin de clôtures nettes.',
    },
    {
        icon: Building2,
        title: 'Multi-établissements',
        text: 'Plusieurs entreprises ou sites sous le même compte propriétaire.',
    },
    {
        icon: Users,
        title: 'Organisation structurée',
        text: 'Rôles séparés (caissier, gestionnaire, comptable) et journal d’audit.',
    },
];

const tourTabs = [
    {
        id: 'sessions',
        label: 'Sessions',
        title: 'Ouvrir et clôturer en confiance',
        text: 'Billetage d’ouverture, clôture avec écarts justifiés, validation par un responsable distinct. Une session validée est immuable.',
        points: ['Fonds de caisse en FCFA', 'Écarts documentés', 'Validation séparée'],
    },
    {
        id: 'membres',
        label: 'Membres',
        title: 'Rôles clairs dès le premier jour',
        text: 'Propriétaire, administrateur, gestionnaire, caissier, comptable — chacun voit et fait ce qui lui revient.',
        points: ['Isolation par entreprise', 'Invitations sécurisées', 'Profils français'],
    },
    {
        id: 'audit',
        label: 'Audit',
        title: 'Traçabilité sans zone grise',
        text: 'Les actions sensibles sur la caisse sont journalisées. Utile pour le contrôle interne et les clôtures.',
        points: ['Historique non modifiable', 'Qui a fait quoi', 'Prêt pour la suite comptable'],
    },
    {
        id: 'api',
        label: 'API',
        title: 'Connecter votre SI',
        text: 'API REST /api/v1 (Sanctum) et webhooks signés HMAC pour brancher vos outils — sans revendiquer des connecteurs non livrés.',
        points: ['Jetons API', 'Webhooks HMAC', 'OpenAPI'],
    },
];

const activeTour = ref(tourTabs[0]?.id ?? 'sessions');

const roadmap = [
    { label: 'Mouvements de caisse', status: 'À venir' },
    { label: 'Ventes et facturation', status: 'À venir' },
    { label: 'Mobile Money', status: 'À venir' },
    { label: 'Comptabilité SYSCOHADA', status: 'À venir' },
];

const ecosystem = [
    { name: 'API REST /api/v1', status: 'available' as const, detail: 'Disponible — authentification Sanctum' },
    { name: 'Webhooks signés', status: 'available' as const, detail: 'Disponible — HMAC' },
    { name: 'NABA TRANS', status: 'coming' as const, detail: 'En cours — transport / billetterie' },
    { name: 'NABA RESTO', status: 'coming' as const, detail: 'En cours — restauration' },
    { name: 'WAGESSE (paie)', status: 'upcoming' as const, detail: 'À venir — aucune intégration affirmée' },
    { name: 'Stocks & inventaire', status: 'upcoming' as const, detail: 'À venir' },
];
</script>

<template>
    <MarketingLayout :title="seo.title" :description="seo.description" :noindex="seo.noindex" :nav="nav" canonical="/">
        <!-- Hero -->
        <section class="relative overflow-hidden">
            <div class="kori-mesh absolute inset-0" aria-hidden="true" />
            <div class="kori-grid-fade absolute inset-0 opacity-20 mix-blend-overlay" aria-hidden="true" />
            <div
                class="relative mx-auto flex max-w-6xl flex-col gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:flex-row lg:items-center lg:px-8 lg:py-28"
            >
                <div class="animate-slide-up max-w-xl text-white">
                    <p class="text-sm font-semibold tracking-wide text-brand-100 uppercase">KORI CAISSE</p>
                    <h1 class="mt-3 text-4xl font-bold tracking-tight sm:text-5xl lg:text-6xl">{{ heroTitle }}</h1>
                    <p class="mt-5 text-base leading-relaxed text-brand-50/90 sm:text-lg">{{ heroSubtitle }}</p>
                    <p v-if="homeExcerpt" class="mt-3 text-sm leading-relaxed text-brand-50/80">{{ homeExcerpt }}</p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <AppButton size="lg" href="/souscription" class="!bg-white !text-brand-800 hover:!bg-brand-50">
                            Démarrer
                            <ArrowRight class="size-4" />
                        </AppButton>
                        <AppButton
                            size="lg"
                            variant="secondary"
                            href="/demo"
                            class="!border-white/30 !bg-white/10 !text-white hover:!bg-white/20"
                        >
                            Demander une démo
                        </AppButton>
                    </div>
                </div>
                <div class="animate-fade-in relative mx-auto w-full max-w-md lg:ml-auto">
                    <div class="rounded-2xl bg-white/10 p-6 shadow-2xl ring-1 ring-white/20 backdrop-blur-sm">
                        <p class="text-sm font-medium text-brand-100">Aperçu produit</p>
                        <p class="mt-2 text-2xl font-bold text-white">Sessions de caisse maîtrisées</p>
                        <ul class="mt-6 space-y-3 text-sm text-brand-50/90">
                            <li class="flex gap-2"><Lock class="mt-0.5 size-4 shrink-0" /> Session validée immuable</li>
                            <li class="flex gap-2">
                                <ShieldCheck class="mt-0.5 size-4 shrink-0" /> Isolation par entreprise
                            </li>
                            <li class="flex gap-2"><Wallet class="mt-0.5 size-4 shrink-0" /> Billetage FCFA</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="homeContent" class="border-b border-slate-200 bg-white py-12">
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                <p class="text-base leading-relaxed whitespace-pre-line text-slate-700">{{ homeContent }}</p>
            </div>
        </section>

        <!-- Features -->
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
            <SectionHeading
                eyebrow="Pourquoi KORI CAISSE"
                title="Une caisse fiable, dès le premier jour"
                subtitle="Le socle actuel couvre caisses, sessions, membres et audit. Les modules suivants sont clairement identifiés comme à venir."
            />
            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <article
                    v-for="(p, i) in pillars"
                    :key="p.title"
                    class="animate-slide-up rounded-2xl bg-white p-6 ring-1 ring-slate-200/80"
                    :style="{ animationDelay: `${i * 80}ms` }"
                >
                    <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-700">
                        <component :is="p.icon" class="size-5" />
                    </span>
                    <h3 class="mt-4 text-lg font-semibold text-slate-900">{{ p.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ p.text }}</p>
                </article>
            </div>
        </section>

        <!-- Secteurs -->
        <section class="border-y border-slate-200 bg-white py-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <SectionHeading
                    eyebrow="Secteurs"
                    title="Conçu pour les organisations de l’espace OHADA"
                    subtitle="Pas de statistiques inventées : des usages concrets, dès le premier établissement."
                />
                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <article
                        v-for="s in sectors"
                        :key="s.title"
                        class="rounded-2xl bg-surface p-5 ring-1 ring-slate-200/80"
                    >
                        <span class="grid size-9 place-items-center rounded-lg bg-brand-50 text-brand-700">
                            <component :is="s.icon" class="size-4" />
                        </span>
                        <h3 class="mt-3 text-base font-semibold text-slate-900">{{ s.title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ s.text }}</p>
                    </article>
                </div>
                <p class="mt-8 text-center text-sm">
                    <Link href="/solutions" class="font-semibold text-brand-700 hover:text-brand-800">
                        Voir les solutions
                    </Link>
                </p>
            </div>
        </section>

        <!-- Product tour -->
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
            <SectionHeading
                eyebrow="Product tour"
                title="Ce que vous pilotez aujourd’hui"
                subtitle="Parcourez les capacités livrées — sans promettre les modules encore en route."
            />
            <div class="mt-10 flex flex-wrap justify-center gap-2" role="tablist" aria-label="Product tour">
                <button
                    v-for="tab in tourTabs"
                    :key="tab.id"
                    type="button"
                    role="tab"
                    class="rounded-lg px-4 py-2 text-sm font-medium transition"
                    :class="
                        activeTour === tab.id
                            ? 'bg-brand-700 text-white'
                            : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-brand-50'
                    "
                    :aria-selected="activeTour === tab.id"
                    @click="activeTour = tab.id"
                >
                    {{ tab.label }}
                </button>
            </div>
            <div
                v-for="tab in tourTabs"
                v-show="activeTour === tab.id"
                :id="`tour-${tab.id}`"
                :key="tab.id"
                role="tabpanel"
                class="animate-fade-in mt-8 grid gap-8 rounded-2xl bg-white p-6 ring-1 ring-slate-200 lg:grid-cols-2 lg:p-10"
            >
                <div>
                    <h3 class="text-2xl font-bold text-slate-900">{{ tab.title }}</h3>
                    <p class="mt-3 text-base leading-relaxed text-slate-600">{{ tab.text }}</p>
                    <ul class="mt-6 space-y-2">
                        <li
                            v-for="point in tab.points"
                            :key="point"
                            class="flex items-center gap-2 text-sm text-slate-700"
                        >
                            <ShieldCheck class="size-4 shrink-0 text-brand-700" />
                            {{ point }}
                        </li>
                    </ul>
                </div>
                <div class="kori-mesh flex min-h-[200px] items-end rounded-xl p-6 text-white">
                    <div>
                        <p class="text-sm font-medium text-brand-100">{{ tab.label }}</p>
                        <p class="mt-2 text-xl font-bold">KORI CAISSE</p>
                        <p class="mt-1 text-sm text-brand-50/90">Fonctionnalité livrée</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Feuille de route -->
        <section class="border-y border-slate-200 bg-white py-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <SectionHeading
                    eyebrow="Feuille de route"
                    title="Fonctionnalités à venir"
                    subtitle="Nous n'annonçons que ce qui est livré ou clairement planifié. Aucun témoignage ni statistique inventés."
                />
                <ul class="mx-auto mt-10 grid max-w-3xl gap-3 sm:grid-cols-2">
                    <li
                        v-for="item in roadmap"
                        :key="item.label"
                        class="flex items-center justify-between rounded-xl bg-surface px-4 py-3 ring-1 ring-slate-200/70"
                    >
                        <span class="text-sm font-medium text-slate-800">{{ item.label }}</span>
                        <ComingSoonBadge :label="comingSoonLabel" />
                    </li>
                </ul>
                <p class="mt-8 text-center text-sm">
                    <Link href="/fonctionnalites" class="font-semibold text-brand-700 hover:text-brand-800">
                        Détail des fonctionnalités
                    </Link>
                </p>
            </div>
        </section>

        <!-- Matériel POS -->
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="grid items-center gap-10 lg:grid-cols-2">
                <div>
                    <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Matériel POS</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Terminaux et périphériques</h2>
                    <p class="mt-4 text-base leading-relaxed text-slate-600">
                        Fondations POS (interfaces, simulateurs, ESC/POS) pour préparer le terrain.
                        <strong class="font-semibold text-slate-800"
                            >Aucune compatibilité matérielle physique n’est déclarée</strong
                        >
                        sans validation en conditions réelles.
                    </p>
                    <div class="mt-6">
                        <AppButton href="/materiel" variant="secondary">
                            <MonitorSmartphone class="size-4" />
                            Voir le matériel
                        </AppButton>
                    </div>
                </div>
                <div class="rounded-2xl bg-amber-50 p-6 ring-1 ring-amber-200">
                    <p class="text-sm font-medium text-amber-900">
                        Pilotes réels et certification matériel :
                        <ComingSoonBadge class="align-middle" :label="comingSoonLabel" />
                        — le simulateur sert uniquement à la recette logicielle.
                    </p>
                </div>
            </div>
        </section>

        <!-- Écosystème -->
        <section class="border-y border-slate-200 bg-white py-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <SectionHeading
                    eyebrow="Écosystème"
                    title="API aujourd’hui, connecteurs métier ensuite"
                    subtitle="On distingue clairement ce qui est disponible de ce qui est en cours — sans revendiquer NABA ou d’autres apps avant livraison."
                />
                <ul class="mx-auto mt-10 grid max-w-4xl gap-3 sm:grid-cols-2">
                    <li
                        v-for="item in ecosystem"
                        :key="item.name"
                        class="flex items-start justify-between gap-3 rounded-xl bg-surface px-4 py-3 ring-1 ring-slate-200/70"
                    >
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ item.name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ item.detail }}</p>
                        </div>
                        <span
                            v-if="item.status === 'available'"
                            class="shrink-0 rounded-md bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-800 ring-1 ring-brand-200"
                        >
                            Disponible
                        </span>
                        <ComingSoonBadge v-else :label="item.status === 'coming' ? 'En cours' : comingSoonLabel" />
                    </li>
                </ul>
                <p class="mt-8 text-center text-sm">
                    <Link
                        href="/integrations"
                        class="inline-flex items-center gap-1 font-semibold text-brand-700 hover:text-brand-800"
                    >
                        <Network class="size-4" />
                        Intégrations et webhooks
                    </Link>
                </p>
            </div>
        </section>

        <!-- Tarifs -->
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
            <SectionHeading
                eyebrow="Tarifs"
                title="Des offres transparentes"
                subtitle="Les montants proviennent du Super Admin. Un tarif non validé s'affiche « Tarif à définir »."
            />
            <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                <article
                    v-for="plan in plans"
                    :key="plan.code"
                    class="flex flex-col rounded-2xl bg-white p-5 ring-1 ring-slate-200"
                >
                    <h3 class="text-lg font-bold text-slate-900">{{ plan.name }}</h3>
                    <p class="mt-1 flex-1 text-sm text-slate-500">{{ plan.description }}</p>
                    <p class="mt-4 text-xl font-semibold text-brand-800">{{ plan.monthly_label }}</p>
                    <p v-if="plan.trial_days" class="mt-1 text-xs text-slate-500">Essai {{ plan.trial_days }} jours</p>
                </article>
            </div>
            <div class="mt-8 text-center">
                <AppButton href="/tarifs" variant="secondary">Comparer les offres</AppButton>
            </div>
        </section>

        <!-- FAQ -->
        <section v-if="faqs.length" class="border-t border-slate-200 bg-white py-16">
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                <SectionHeading title="Questions fréquentes" />
                <div class="mt-10 space-y-4">
                    <details
                        v-for="faq in faqs"
                        :key="faq.question"
                        class="group rounded-xl bg-surface p-4 ring-1 ring-slate-200 open:ring-brand-200"
                    >
                        <summary class="cursor-pointer list-none font-medium text-slate-900 marker:content-none">
                            {{ faq.question }}
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ faq.answer }}</p>
                    </details>
                </div>
                <p class="mt-6 text-center text-sm">
                    <Link href="/faq" class="font-semibold text-brand-700 hover:text-brand-800">Toute la FAQ</Link>
                </p>
            </div>
        </section>

        <!-- CTA -->
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="kori-mesh animate-scale-in rounded-3xl px-6 py-12 text-center text-white sm:px-12">
                <h2 class="text-3xl font-bold tracking-tight">Prêt à piloter vos caisses ?</h2>
                <p class="mx-auto mt-3 max-w-xl text-brand-50/90">
                    Créez votre demande de souscription en quelques étapes — sans paiement en ligne pour le moment.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <AppButton size="lg" href="/souscription" class="!bg-white !text-brand-800">Souscrire</AppButton>
                    <AppButton
                        size="lg"
                        href="/contact"
                        variant="secondary"
                        class="!bg-white/10 !text-white hover:!bg-white/20"
                    >
                        Nous contacter
                    </AppButton>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
