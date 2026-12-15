<script setup lang="ts">
import ComingSoonBadge from '@/Components/marketing/ComingSoonBadge.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
interface NavLink {
    label: string;
    href: string;
}
interface Seo {
    title: string;
    description: string;
    noindex: boolean;
}
defineProps<{ nav: NavLink[]; seo: Seo; comingSoonLabel?: string }>();
</script>
<template>
    <MarketingLayout :title="seo.title" :description="seo.description" :noindex="seo.noindex" :nav="nav">
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Intégrations</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">API et webhooks</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    Une API REST /api/v1 et des webhooks signés HMAC sont disponibles pour connecter votre système
                    d'information.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-3xl space-y-4 px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-slate-600">
                Les connecteurs métier avancés arriveront progressivement et seront annoncés seulement lorsqu'ils seront
                prêts.
                <ComingSoonBadge v-if="comingSoonLabel" :label="comingSoonLabel" />
            </p>
        </section>
    </MarketingLayout>
</template>
