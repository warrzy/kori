<script setup lang="ts">
import ComingSoonBadge from '@/Components/marketing/ComingSoonBadge.vue';
import SectionHeading from '@/Components/marketing/SectionHeading.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Building2, Lock, ShieldCheck, Wallet } from '@lucide/vue';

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
    },
    {
        icon: Building2,
        title: 'Multi-entreprises',
        text: "Isolation stricte des données, rôles et journal d'audit intégrés.",
    },
    {
        icon: ShieldCheck,
        title: 'Référentiel OHADA',
        text: 'Conçu pour SYSCOHADA révisé — montants en unités mineures, devises OHADA.',
    },
];

const roadmap = [
    { label: 'Mouvements de caisse', status: 'À venir' },
    { label: 'Ventes et facturation', status: 'À venir' },
    { label: 'Mobile Money', status: 'À venir' },
    { label: 'Comptabilité SYSCOHADA', status: 'À venir' },
];
</script>

<template>
    <MarketingLayout :title="seo.title" :description="seo.description" :noindex="seo.noindex" :nav="nav">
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
            </div>
        </section>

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
                <AppButton href="/tarifs" variant="secondary">Voir les tarifs</AppButton>
            </div>
        </section>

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
