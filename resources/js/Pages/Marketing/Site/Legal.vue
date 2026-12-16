<script setup lang="ts">
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { computed } from 'vue';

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
    legalSlug: string;
    cms?: { title?: string; body?: { content?: string } } | null;
}>();

const titles: Record<string, string> = {
    'mentions-legales': 'Mentions légales',
    confidentialite: 'Politique de confidentialité',
    'conditions-utilisation': "Conditions d'utilisation",
};

const title = computed(() => props.cms?.title || titles[props.legalSlug] || 'Informations légales');

const fallback = computed(() => {
    if (props.legalSlug === 'confidentialite') {
        return "Nous collectons uniquement les données nécessaires au fonctionnement du service et au traitement de vos demandes (contact, démo, souscription). Hors production, l'indexation des moteurs de recherche est désactivée.";
    }
    if (props.legalSlug === 'conditions-utilisation') {
        return "L'utilisation de KORI CAISSE est soumise aux présentes conditions. Les fonctionnalités évoluent par lots ; les modules marqués « À venir » ne font pas partie du service courant.";
    }
    return 'Éditeur : KORI CAISSE. Hébergement et coordonnées complètes seront précisés avant la mise en production. Ce texte peut être remplacé via le CMS Super Admin.';
});
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        :canonical="`/${legalSlug}`"
    >
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <h1 class="text-4xl font-bold tracking-tight text-slate-900">{{ title }}</h1>
            </div>
        </section>
        <section class="prose prose-slate mx-auto max-w-3xl px-4 py-12 sm:px-6">
            <p class="whitespace-pre-line text-slate-600">{{ cms?.body?.content || fallback }}</p>
        </section>
    </MarketingLayout>
</template>
