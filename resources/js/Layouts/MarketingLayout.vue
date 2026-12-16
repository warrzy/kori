<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import BrandLogo from '@/Components/ui/BrandLogo.vue';
import FlashMessages from '@/Components/ui/FlashMessages.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';

export interface NavLink {
    label: string;
    href: string;
}

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        noindex?: boolean;
        nav?: NavLink[];
        /** Chemin canonique (ex. `/` ou `/tarifs`). */
        canonical?: string;
        ogImage?: string;
    }>(),
    { description: '', noindex: true, nav: () => [], canonical: '', ogImage: '' },
);

const page = usePage();
const mobileOpen = ref(false);
const scrolled = ref(false);
const year = new Date().getFullYear();

const origin = computed(() => {
    const shared = page.props as { app?: { url?: string }; canonicalPath?: string };
    const appUrl = shared.app?.url;
    if (typeof appUrl === 'string' && appUrl !== '') {
        return appUrl.replace(/\/$/, '');
    }
    if (typeof window !== 'undefined') {
        return window.location.origin;
    }

    return '';
});

const resolvedCanonicalPath = computed(() => {
    if (props.canonical) {
        return props.canonical;
    }
    const fromPage = (page.props as { canonicalPath?: string }).canonicalPath;

    return typeof fromPage === 'string' ? fromPage : '';
});

const canonicalUrl = computed(() => {
    const path = resolvedCanonicalPath.value;
    if (!path) {
        return '';
    }
    const normalized = path.startsWith('/') ? path : `/${path}`;

    return origin.value ? `${origin.value}${normalized === '/' ? '/' : normalized}` : normalized;
});

const ogImageUrl = computed(() => {
    if (props.ogImage) {
        return props.ogImage.startsWith('http') ? props.ogImage : `${origin.value}${props.ogImage}`;
    }

    return origin.value ? `${origin.value}/favicon.svg` : '/favicon.svg';
});

const jsonLd = computed(() =>
    JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'SoftwareApplication',
        name: 'KORI CAISSE',
        applicationCategory: 'BusinessApplication',
        operatingSystem: 'Web',
        description:
            props.description ||
            "Solution SaaS de gestion de caisse pour les entreprises d'Afrique de l'Ouest et Centrale, conçue pour OHADA / SYSCOHADA.",
        url: origin.value || undefined,
        inLanguage: 'fr-FR',
        offers: {
            '@type': 'Offer',
            price: '0',
            priceCurrency: 'XOF',
            description: 'Tarifs publiés après validation métier — « Tarif à définir » tant que non validés.',
        },
    }),
);

function onScroll(): void {
    scrolled.value = window.scrollY > 8;
}

onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
});
onUnmounted(() => window.removeEventListener('scroll', onScroll));

const legal = [
    { label: 'Mentions légales', href: '/mentions-legales' },
    { label: 'Confidentialité', href: '/confidentialite' },
    { label: "Conditions d'utilisation", href: '/conditions-utilisation' },
];
</script>

<template>
    <Head :title="title">
        <meta v-if="description" head-key="description" name="description" :content="description" />
        <meta
            head-key="robots"
            name="robots"
            :content="noindex ? 'noindex, nofollow' : 'index, follow'"
        />
        <link v-if="canonicalUrl" head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta head-key="og:type" property="og:type" content="website" />
        <meta head-key="og:title" property="og:title" :content="title" />
        <meta v-if="description" head-key="og:description" property="og:description" :content="description" />
        <meta v-if="canonicalUrl" head-key="og:url" property="og:url" :content="canonicalUrl" />
        <meta head-key="og:site_name" property="og:site_name" content="KORI CAISSE" />
        <meta head-key="og:locale" property="og:locale" content="fr_FR" />
        <meta head-key="og:image" property="og:image" :content="ogImageUrl" />
        <meta head-key="twitter:card" name="twitter:card" content="summary" />
        <meta head-key="twitter:title" name="twitter:title" :content="title" />
        <meta v-if="description" head-key="twitter:description" name="twitter:description" :content="description" />
        <!-- JSON-LD SoftwareApplication (pas de claim de certification OHADA) -->
        <component :is="'script'" type="application/ld+json">{{ jsonLd }}</component>
    </Head>

    <div class="flex min-h-screen flex-col bg-surface text-slate-900">
        <header
            class="sticky top-0 z-40 border-b transition-colors duration-200"
            :class="
                scrolled
                    ? 'border-slate-200/80 bg-white/90 backdrop-blur-md'
                    : 'border-transparent bg-surface/80 backdrop-blur-sm'
            "
        >
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <Link href="/" class="shrink-0" aria-label="KORI CAISSE — accueil">
                    <BrandLogo size="md" tone="brand" />
                </Link>

                <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigation principale">
                    <Link
                        v-for="item in props.nav"
                        :key="item.href"
                        :href="item.href"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-brand-50 hover:text-brand-800"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="hidden items-center gap-2 sm:flex">
                    <AppButton variant="ghost" size="sm" href="/connexion">Connexion</AppButton>
                    <AppButton size="sm" href="/souscription">Essayer</AppButton>
                </div>

                <button
                    type="button"
                    class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                    :aria-expanded="mobileOpen"
                    aria-controls="marketing-mobile-nav"
                    aria-label="Ouvrir le menu"
                    @click="mobileOpen = !mobileOpen"
                >
                    <Menu v-if="!mobileOpen" class="size-6" />
                    <X v-else class="size-6" />
                </button>
            </div>

            <div
                v-if="mobileOpen"
                id="marketing-mobile-nav"
                class="animate-fade-in border-t border-slate-100 bg-white px-4 py-4 lg:hidden"
            >
                <nav class="flex flex-col gap-1" aria-label="Navigation mobile">
                    <Link
                        v-for="item in props.nav"
                        :key="item.href"
                        :href="item.href"
                        class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-brand-50"
                        @click="mobileOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
                <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-4">
                    <AppButton variant="secondary" block href="/connexion">Connexion</AppButton>
                    <AppButton block href="/souscription">Essayer KORI CAISSE</AppButton>
                </div>
            </div>
        </header>

        <FlashMessages />

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-3 lg:px-8">
                <div>
                    <BrandLogo size="md" tone="brand" show-tagline />
                    <p class="mt-3 max-w-xs text-sm text-slate-500">
                        Gestion de caisse pour les entreprises de l'espace OHADA / SYSCOHADA.
                    </p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-900">Produit</p>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600">
                        <li v-for="item in props.nav.slice(0, 5)" :key="item.href">
                            <Link :href="item.href" class="hover:text-brand-800">{{ item.label }}</Link>
                        </li>
                    </ul>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-900">Légal</p>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600">
                        <li v-for="item in legal" :key="item.href">
                            <Link :href="item.href" class="hover:text-brand-800">{{ item.label }}</Link>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-slate-100 py-4 text-center text-xs text-slate-500">
                © {{ year }} KORI CAISSE. Tous droits réservés.
            </div>
        </footer>
    </div>
</template>
