<script setup lang="ts">
import AppIcon from '@/Components/ui/AppIcon.vue';
import BrandLogo from '@/Components/ui/BrandLogo.vue';
import FlashMessages from '@/Components/ui/FlashMessages.vue';
import type { IconName } from '@/Components/ui/icons';
import { useNetwork } from '@/composables/useNetwork';
import { usePermissions } from '@/composables/usePermissions';
import type { Permission } from '@/types';
import { Bell, ChevronDown, ChevronsLeft, ChevronsRight, CircleHelp, Wifi, WifiOff } from '@lucide/vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

defineProps<{ title: string }>();

const page = usePage();
const { can } = usePermissions();
const { online } = useNetwork();
const mobileOpen = ref(false);
const collapsed = ref(false);
const profileOpen = ref(false);
const notifOpen = ref(false);
const helpOpen = ref(false);
const notifRoot = ref<HTMLElement | null>(null);
const helpRoot = ref<HTMLElement | null>(null);
const profileRoot = ref<HTMLElement | null>(null);

interface NavItem {
    label: string;
    route: string;
    match: string;
    icon: IconName;
    permission?: Permission;
    /** Lien visible seulement hors production (simulateur). */
    simulatorOnly?: boolean;
}

interface NavGroup {
    id: string;
    label: string;
    items: NavItem[];
}

const groups: NavGroup[] = [
    {
        id: 'pilotage',
        label: 'Pilotage',
        items: [{ label: 'Tableau de bord', route: 'dashboard', match: 'dashboard', icon: 'dashboard' }],
    },
    {
        id: 'caisse',
        label: 'Gestion de caisse',
        items: [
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
            {
                label: 'Mouvements',
                route: 'cash.movements.index',
                match: 'cash.movements.*',
                icon: 'audit',
                permission: 'movements.view',
            },
            {
                label: 'Brouillard',
                route: 'cash.movements.brouillard',
                match: 'cash.movements.brouillard',
                icon: 'session',
                permission: 'movements.view',
            },
            {
                label: 'Dépenses',
                route: 'expenses.requests.index',
                match: 'expenses.requests.*',
                icon: 'audit',
                permission: 'expenses.view',
            },
            {
                label: 'Ventes',
                route: 'sales.invoices.index',
                match: 'sales.invoices.*',
                icon: 'audit',
                permission: 'sales.view',
            },
        ],
    },
    {
        id: 'equipe',
        label: 'Équipe',
        items: [
            {
                label: 'Membres',
                route: 'members.index',
                match: 'members.*',
                icon: 'users',
                permission: 'members.view',
            },
        ],
    },
    {
        id: 'materiel',
        label: 'Matériel',
        items: [
            {
                label: 'Terminaux',
                route: 'hardware.terminals.index',
                match: 'hardware.terminals.*',
                icon: 'register',
                permission: 'terminals.manage',
            },
            {
                label: 'Simulateur POS',
                route: 'hardware.simulator',
                match: 'hardware.simulator*',
                icon: 'session',
                permission: 'printer.test',
                simulatorOnly: true,
            },
        ],
    },
    {
        id: 'connexion',
        label: 'Connexions',
        items: [
            {
                label: 'Intégrations',
                route: 'integrations.index',
                match: 'integrations.*',
                icon: 'settings',
                permission: 'company.manage',
            },
        ],
    },
    {
        id: 'admin',
        label: 'Administration',
        items: [
            {
                label: "Journal d'audit",
                route: 'audit.index',
                match: 'audit.*',
                icon: 'audit',
                permission: 'audit.view',
            },
            {
                label: 'Messagerie',
                route: 'company.mail-logs',
                match: 'company.mail-logs',
                icon: 'audit',
                permission: 'audit.view',
            },
            {
                label: 'Paramètres',
                route: 'company.settings.edit',
                match: 'company.settings.*',
                icon: 'settings',
                permission: 'company.manage',
            },
        ],
    },
];

const openGroups = ref<Record<string, boolean>>(Object.fromEntries(groups.map((g) => [g.id, true])));

const simulatorOk = computed(() => page.props.app.simulator_available !== false);

function itemVisible(item: NavItem): boolean {
    if (item.simulatorOnly && !simulatorOk.value) {
        return false;
    }
    // Simulateur : printer.test OU sessions.operate (aligné backend).
    if (item.simulatorOnly) {
        return can('printer.test') || can('sessions.operate');
    }
    return !item.permission || can(item.permission);
}

const visibleGroups = computed(() =>
    groups.map((g) => ({ ...g, items: g.items.filter(itemVisible) })).filter((g) => g.items.length > 0),
);

const company = computed(() => page.props.auth.company);
const user = computed(() => page.props.auth.user);
const companies = computed(() => page.props.auth.companies);
const canViewRegisters = computed(() => can('registers.view'));

function switchCompany(event: Event): void {
    const uuid = (event.target as HTMLSelectElement).value;
    router.put(route('company.switch'), { company: uuid });
}

function logout(): void {
    router.post(route('logout'));
}

function toggleGroup(id: string): void {
    openGroups.value[id] = !openGroups.value[id];
}

function closeFloatingPanels(): void {
    notifOpen.value = false;
    helpOpen.value = false;
    profileOpen.value = false;
}

function toggleNotifications(): void {
    helpOpen.value = false;
    profileOpen.value = false;
    notifOpen.value = !notifOpen.value;
}

function toggleHelp(): void {
    notifOpen.value = false;
    profileOpen.value = false;
    helpOpen.value = !helpOpen.value;
}

function toggleProfile(): void {
    notifOpen.value = false;
    helpOpen.value = false;
    profileOpen.value = !profileOpen.value;
}

function onDocumentClick(event: MouseEvent): void {
    const target = event.target as Node | null;
    if (!target) {
        return;
    }
    if (notifOpen.value && notifRoot.value && !notifRoot.value.contains(target)) {
        notifOpen.value = false;
    }
    if (helpOpen.value && helpRoot.value && !helpRoot.value.contains(target)) {
        helpOpen.value = false;
    }
    if (profileOpen.value && profileRoot.value && !profileRoot.value.contains(target)) {
        profileOpen.value = false;
    }
}

function onDocumentKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        closeFloatingPanels();
    }
}

const removeNavigateListener = router.on('navigate', () => {
    mobileOpen.value = false;
    closeFloatingPanels();
});

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onDocumentKeydown);
});

onUnmounted(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onDocumentKeydown);
    removeNavigateListener();
});

const sidebarWidth = computed(() => (collapsed.value ? 'lg:w-[4.5rem]' : 'lg:w-64'));
const mainPad = computed(() => (collapsed.value ? 'lg:pl-[4.5rem]' : 'lg:pl-64'));
</script>

<template>
    <Head :title="title" />
    <div class="min-h-screen bg-surface">
        <!-- Barre supérieure mobile -->
        <header
            class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 py-2.5 backdrop-blur lg:hidden"
        >
            <Link :href="route('dashboard')" class="min-w-0">
                <BrandLogo size="sm" />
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
            class="fixed inset-y-0 left-0 z-40 flex flex-col border-r border-slate-200/80 bg-white transition-all duration-200 lg:translate-x-0"
            :class="[sidebarWidth, mobileOpen ? 'w-72 translate-x-0' : 'w-72 -translate-x-full']"
        >
            <div class="flex h-14 items-center justify-between gap-2 border-b border-slate-100 px-3">
                <Link
                    :href="route('dashboard')"
                    class="flex min-w-0 items-center"
                    :class="collapsed ? 'lg:w-full lg:justify-center' : ''"
                >
                    <BrandLogo class="lg:hidden" size="sm" />
                    <BrandLogo class="hidden lg:inline-flex" :variant="collapsed ? 'mark' : 'full'" size="sm" />
                </Link>
                <button
                    type="button"
                    class="hidden rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 lg:inline-flex"
                    :aria-label="collapsed ? 'Étendre le menu' : 'Réduire le menu'"
                    @click="collapsed = !collapsed"
                >
                    <ChevronsRight v-if="collapsed" class="size-4" />
                    <ChevronsLeft v-else class="size-4" />
                </button>
            </div>

            <div v-show="!collapsed" class="border-b border-slate-100 px-3 py-3">
                <label
                    for="company-switch"
                    class="mb-1 block text-[10px] font-semibold tracking-wider text-slate-400 uppercase"
                    >Entreprise</label
                >
                <select
                    v-if="companies.length > 1"
                    id="company-switch"
                    :value="company?.uuid"
                    class="block w-full rounded-lg border-slate-200 text-sm focus:border-brand-600 focus:ring-brand-600"
                    data-testid="company-switch"
                    @change="switchCompany"
                >
                    <option v-for="c in companies" :key="c.uuid" :value="c.uuid">{{ c.name }}</option>
                </select>
                <p v-else id="company-switch" class="truncate text-sm font-semibold text-slate-900">
                    {{ company?.name }}
                </p>
                <p class="mt-0.5 truncate text-xs text-slate-500">
                    {{ page.props.auth.role?.label }} · {{ company?.currency_symbol }}
                </p>
            </div>

            <nav class="flex-1 space-y-4 overflow-y-auto px-2 py-3" aria-label="Navigation principale">
                <div v-for="group in visibleGroups" :key="group.id">
                    <button
                        v-if="!collapsed"
                        type="button"
                        class="mb-1 flex w-full items-center justify-between px-2 text-[10px] font-semibold tracking-wider text-slate-400 uppercase"
                        @click="toggleGroup(group.id)"
                    >
                        {{ group.label }}
                        <ChevronDown class="size-3.5 transition" :class="openGroups[group.id] ? '' : '-rotate-90'" />
                    </button>
                    <div v-show="collapsed || openGroups[group.id]" class="space-y-0.5">
                        <Link
                            v-for="item in group.items"
                            :key="item.route"
                            :href="route(item.route)"
                            class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium transition"
                            :class="[
                                route().current(item.match)
                                    ? 'bg-brand-50 text-brand-800'
                                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                                collapsed ? 'lg:justify-center' : '',
                            ]"
                            :aria-current="route().current(item.match) ? 'page' : undefined"
                            :title="collapsed ? item.label : undefined"
                        >
                            <AppIcon :name="item.icon" class="size-5 shrink-0" />
                            <span v-show="!collapsed">{{ item.label }}</span>
                        </Link>
                    </div>
                </div>
            </nav>

            <div class="border-t border-slate-100 p-2">
                <Link
                    :href="route('profile.edit')"
                    class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-slate-700 hover:bg-slate-50"
                    :class="collapsed ? 'lg:justify-center' : ''"
                    :title="collapsed ? user?.name : undefined"
                >
                    <span
                        class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-800"
                        >{{ user?.name?.charAt(0)?.toUpperCase() }}</span
                    >
                    <span v-show="!collapsed" class="min-w-0">
                        <span class="block truncate font-medium">{{ user?.name }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ user?.email }}</span>
                    </span>
                </Link>
                <button
                    type="button"
                    class="mt-0.5 flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-slate-600 hover:bg-slate-50"
                    :class="collapsed ? 'lg:justify-center' : ''"
                    data-testid="logout"
                    :title="collapsed ? 'Se déconnecter' : undefined"
                    @click="logout"
                >
                    <AppIcon name="logout" class="size-5" />
                    <span v-show="!collapsed">Se déconnecter</span>
                </button>
            </div>
        </aside>

        <div :class="mainPad" class="flex min-h-screen flex-col transition-all duration-200">
            <!-- Top bar desktop -->
            <header
                class="sticky top-0 z-20 hidden h-14 items-center justify-between border-b border-slate-200/80 bg-white/90 px-6 backdrop-blur lg:flex"
            >
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ title }}</p>
                    <p class="truncate text-xs text-slate-500">{{ company?.name }}</p>
                </div>
                <div class="flex items-center gap-1">
                    <span
                        class="mr-2 inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium"
                        :class="online ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900'"
                        :title="online ? 'Connecté au réseau' : 'Hors ligne'"
                        data-testid="network-indicator"
                    >
                        <Wifi v-if="online" class="size-3.5" />
                        <WifiOff v-else class="size-3.5" />
                        {{ online ? 'En ligne' : 'Hors ligne' }}
                    </span>

                    <div ref="notifRoot" class="relative" @click.stop>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                            aria-label="Notifications"
                            :aria-expanded="notifOpen"
                            data-testid="notifications-stub"
                            @click="toggleNotifications"
                        >
                            <Bell class="size-5" />
                        </button>
                        <div
                            v-if="notifOpen"
                            class="animate-scale-in absolute right-0 mt-2 w-72 rounded-xl bg-white p-4 text-sm shadow-lg ring-1 ring-slate-200"
                            data-testid="notifications-panel"
                            role="dialog"
                            aria-label="Notifications"
                        >
                            <p class="font-semibold text-slate-900">Notifications</p>
                            <p class="mt-2 text-slate-500">Aucune notification pour le moment.</p>
                            <p class="mt-1 text-xs text-slate-400">
                                Les alertes apparaîtront ici lorsqu’elles seront configurées.
                            </p>
                        </div>
                    </div>

                    <div ref="helpRoot" class="relative" @click.stop>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                            aria-label="Centre d'aide"
                            :aria-expanded="helpOpen"
                            data-testid="help-stub"
                            @click="toggleHelp"
                        >
                            <CircleHelp class="size-5" />
                        </button>
                        <div
                            v-if="helpOpen"
                            class="animate-scale-in absolute right-0 mt-2 w-80 rounded-xl bg-white p-4 text-sm shadow-lg ring-1 ring-slate-200"
                            data-testid="help-panel"
                            role="dialog"
                            aria-label="Centre d'aide"
                        >
                            <p class="font-semibold text-slate-900">Centre d'aide</p>
                            <p class="mt-2 text-slate-500">
                                Besoin d’un coup de main ? Accédez rapidement aux pages utiles ou contactez le support.
                            </p>
                            <ul class="mt-3 space-y-1">
                                <li>
                                    <Link
                                        :href="route('dashboard')"
                                        class="block rounded-lg px-2 py-1.5 text-brand-700 hover:bg-brand-50"
                                        @click="helpOpen = false"
                                    >
                                        Tableau de bord
                                    </Link>
                                </li>
                                <li v-if="canViewRegisters">
                                    <Link
                                        :href="route('cash.registers.index')"
                                        class="block rounded-lg px-2 py-1.5 text-brand-700 hover:bg-brand-50"
                                        @click="helpOpen = false"
                                    >
                                        Caisses
                                    </Link>
                                </li>
                                <li>
                                    <a
                                        href="mailto:support@koricaisse.com"
                                        class="block rounded-lg px-2 py-1.5 text-brand-700 hover:bg-brand-50"
                                    >
                                        Contacter le support
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div ref="profileRoot" class="relative ml-1" @click.stop>
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-100"
                            :aria-expanded="profileOpen"
                            @click="toggleProfile"
                        >
                            <span
                                class="grid size-7 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-800"
                                >{{ user?.name?.charAt(0)?.toUpperCase() }}</span
                            >
                            <ChevronDown class="size-4 text-slate-400" />
                        </button>
                        <div
                            v-if="profileOpen"
                            class="animate-scale-in absolute right-0 mt-2 w-56 rounded-xl bg-white py-1 shadow-lg ring-1 ring-slate-200"
                        >
                            <Link
                                :href="route('profile.edit')"
                                class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                                >Mon profil</Link
                            >
                            <a
                                href="/fonctionnalites"
                                class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                                >Site commercial</a
                            >
                            <button
                                type="button"
                                class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                                @click="logout"
                            >
                                Se déconnecter
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1">
                <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8 lg:py-6">
                    <FlashMessages class="mb-4" />
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
