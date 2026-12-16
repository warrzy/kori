<script setup lang="ts">
import AppIcon from '@/Components/ui/AppIcon.vue';
import BrandLogo from '@/Components/ui/BrandLogo.vue';
import FlashMessages from '@/Components/ui/FlashMessages.vue';
import type { IconName } from '@/Components/ui/icons';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted, ref } from 'vue';

defineProps<{ title: string }>();

const page = usePage();
const mobileOpen = ref(false);
const user = computed(() => page.props.auth.user);

interface NavItem {
    label: string;
    route: string;
    match: string;
    icon: IconName;
}

const items: NavItem[] = [
    { label: 'Tableau de bord', route: 'platform.dashboard', match: 'platform.dashboard', icon: 'dashboard' },
    { label: 'Entreprises', route: 'platform.companies', match: 'platform.companies*', icon: 'building' },
    { label: 'Utilisateurs', route: 'platform.users', match: 'platform.users', icon: 'users' },
    { label: 'Abonnements', route: 'platform.subscriptions', match: 'platform.subscriptions', icon: 'session' },
    { label: 'Offres', route: 'platform.plans', match: 'platform.plans*', icon: 'register' },
    { label: 'Paiements', route: 'platform.payments', match: 'platform.payments', icon: 'check' },
    { label: 'Messagerie', route: 'platform.emails', match: 'platform.emails*', icon: 'user' },
    {
        label: 'Souscriptions',
        route: 'platform.site.subscription-intents',
        match: 'platform.site.subscription-intents*',
        icon: 'session',
    },
    { label: 'Paramètres', route: 'platform.settings', match: 'platform.settings*', icon: 'settings' },
    { label: 'Journal', route: 'platform.audit', match: 'platform.audit', icon: 'audit' },
    { label: 'Monitoring', route: 'platform.monitoring', match: 'platform.monitoring', icon: 'alert' },
    { label: 'Site', route: 'platform.site.dashboard', match: 'platform.site.*', icon: 'building' },
];

function logout(): void {
    router.post(route('logout'));
}

const removeNavigateListener = router.on('navigate', () => (mobileOpen.value = false));
onUnmounted(removeNavigateListener);
</script>

<template>
    <Head :title="title" />
    <div class="min-h-screen bg-slate-50">
        <header
            class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 lg:hidden"
        >
            <Link :href="route('platform.dashboard')" class="flex min-w-0 items-center gap-2 font-bold text-brand-800">
                <BrandLogo variant="mark" size="sm" />
                <span class="truncate text-sm">KORI CAISSE · Plateforme</span>
            </Link>
            <button
                type="button"
                class="rounded-md p-2 text-slate-600 hover:bg-slate-100"
                :aria-expanded="mobileOpen"
                aria-controls="platform-navigation"
                aria-label="Ouvrir le menu"
                @click="mobileOpen = !mobileOpen"
            >
                <AppIcon :name="mobileOpen ? 'close' : 'menu'" class="size-6" />
            </button>
        </header>

        <div
            v-if="mobileOpen"
            class="fixed inset-0 z-20 bg-slate-900/40 lg:hidden"
            aria-hidden="true"
            @click="mobileOpen = false"
        />

        <aside
            id="platform-navigation"
            class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="hidden items-center gap-2 px-6 py-5 lg:flex">
                <BrandLogo variant="mark" size="sm" />
                <span class="text-sm font-bold text-slate-900">KORI CAISSE · Plateforme</span>
            </div>

            <p
                class="border-b border-slate-100 px-4 pb-4 text-xs font-medium tracking-wide text-slate-500 uppercase lg:px-6"
            >
                Administration centrale
            </p>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Navigation plateforme">
                <Link
                    v-for="item in items"
                    :key="item.route"
                    :href="route(item.route)"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium"
                    :class="
                        route().current(item.match)
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                    "
                    :aria-current="route().current(item.match) ? 'page' : undefined"
                >
                    <AppIcon :name="item.icon" />
                    {{ item.label }}
                </Link>
            </nav>

            <div class="border-t border-slate-100 p-3">
                <Link
                    :href="route('profile.edit')"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
                >
                    <AppIcon name="user" />
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{ user?.name }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ user?.email }}</span>
                    </span>
                </Link>
                <button
                    type="button"
                    class="mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-50"
                    @click="logout"
                >
                    <AppIcon name="logout" /> Se déconnecter
                </button>
            </div>
        </aside>

        <main class="lg:pl-72">
            <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8 lg:py-6">
                <FlashMessages class="mb-4" />
                <slot />
            </div>
        </main>
    </div>
</template>
