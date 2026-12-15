<script setup lang="ts">
import AppIcon from '@/Components/ui/AppIcon.vue';
import FlashMessages from '@/Components/ui/FlashMessages.vue';
import type { IconName } from '@/Components/ui/icons';
import { usePermissions } from '@/composables/usePermissions';
import type { Permission } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted, ref } from 'vue';

defineProps<{ title: string }>();

const page = usePage();
const { can } = usePermissions();
const mobileOpen = ref(false);

interface NavItem {
    label: string;
    route: string;
    match: string;
    icon: IconName;
    permission?: Permission;
}

const items: NavItem[] = [
    { label: 'Tableau de bord', route: 'dashboard', match: 'dashboard', icon: 'dashboard' },
    {
        label: 'Caisses',
        route: 'cash.registers.index',
        match: 'cash.registers.*',
        icon: 'register',
        permission: 'registers.view',
    },
    {
        label: 'Sessions',
        route: 'cash.sessions.index',
        match: 'cash.sessions.*',
        icon: 'session',
        permission: 'registers.view',
    },
    { label: 'Membres', route: 'members.index', match: 'members.*', icon: 'users', permission: 'members.view' },
    {
        label: 'Terminaux',
        route: 'hardware.terminals.index',
        match: 'hardware.terminals.*',
        icon: 'register',
        permission: 'terminals.manage',
    },
    { label: "Journal d'audit", route: 'audit.index', match: 'audit.*', icon: 'audit', permission: 'audit.view' },
    {
        label: 'Intégrations',
        route: 'integrations.index',
        match: 'integrations.*',
        icon: 'settings',
        permission: 'company.manage',
    },
    {
        label: 'Paramètres',
        route: 'company.settings.edit',
        match: 'company.settings.*',
        icon: 'settings',
        permission: 'company.manage',
    },
];

const visibleItems = computed(() => items.filter((item) => !item.permission || can(item.permission)));
const company = computed(() => page.props.auth.company);
const user = computed(() => page.props.auth.user);
const companies = computed(() => page.props.auth.companies);

function switchCompany(event: Event): void {
    const uuid = (event.target as HTMLSelectElement).value;
    router.put(route('company.switch'), { company: uuid });
}

function logout(): void {
    router.post(route('logout'));
}

// Fermeture du menu mobile à chaque navigation ; écouteur retiré au démontage (pas de fuite).
const removeNavigateListener = router.on('navigate', () => (mobileOpen.value = false));
onUnmounted(removeNavigateListener);
</script>

<template>
    <Head :title="title" />
    <div class="min-h-screen">
        <!-- Barre supérieure mobile -->
        <header
            class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 lg:hidden"
        >
            <Link :href="route('dashboard')" class="flex items-center gap-2 font-bold text-brand-800">
                <span class="grid size-8 place-items-center rounded-lg bg-brand-700 text-white">K</span> KORI
            </Link>
            <button
                type="button"
                class="rounded-md p-2 text-slate-600 hover:bg-slate-100"
                :aria-expanded="mobileOpen"
                aria-controls="navigation"
                aria-label="Ouvrir le menu"
                data-testid="menu-toggle"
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

        <!-- Navigation latérale -->
        <aside
            id="navigation"
            class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="hidden items-center gap-2 px-6 py-5 text-lg font-bold text-brand-800 lg:flex">
                <span class="grid size-9 place-items-center rounded-lg bg-brand-700 text-white">K</span> KORI
            </div>

            <div class="border-b border-slate-100 px-4 pt-4 pb-4 lg:pt-0">
                <label
                    for="company-switch"
                    class="mb-1 block text-xs font-medium tracking-wide text-slate-500 uppercase"
                    >Entreprise</label
                >
                <select
                    v-if="companies.length > 1"
                    id="company-switch"
                    :value="company?.uuid"
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"
                    data-testid="company-switch"
                    @change="switchCompany"
                >
                    <option v-for="c in companies" :key="c.uuid" :value="c.uuid">{{ c.name }}</option>
                </select>
                <p v-else id="company-switch" class="truncate text-sm font-semibold text-slate-900">
                    {{ company?.name }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ page.props.auth.role?.label }} · {{ company?.currency_symbol }}
                </p>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Navigation principale">
                <Link
                    v-for="item in visibleItems"
                    :key="item.route"
                    :href="route(item.route)"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium"
                    :class="
                        route().current(item.match)
                            ? 'bg-brand-50 text-brand-800'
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
                    data-testid="logout"
                    @click="logout"
                >
                    <AppIcon name="logout" /> Se déconnecter
                </button>
            </div>
        </aside>

        <main class="lg:pl-72">
            <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <FlashMessages class="mb-4" />
                <slot />
            </div>
        </main>
    </div>
</template>
