<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Armchair,
    BarChart3,
    CalendarClock,
    ChevronDown,
    ExternalLink,
    LayoutDashboard,
    LogOut,
    Menu,
    PanelLeftClose,
    PanelLeftOpen,
    Settings,
    User,
    Users,
    UtensilsCrossed,
    Video,
    X,
} from 'lucide-vue-next';
import BrandLogo from '@/Components/BrandLogo.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import SidebarNavItem from '@/Components/SidebarNavItem.vue';
import type { SharedPageProps, UserRoleSlug } from '@/types';
import type { Component } from 'vue';

interface NavItemConfig {
    key: string;
    label: string;
    icon: Component;
    href?: string;
    active?: boolean;
    disabled?: boolean;
    badge?: string;
    roles: UserRoleSlug[];
}

const props = withDefaults(
    defineProps<{
        title: string;
        breadcrumb?: string;
    }>(),
    {
        breadcrumb: 'Overview',
    }
);

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);

const sidebarCollapsed = ref(false);
const mobileSidebarOpen = ref(false);
const profileMenuOpen = ref(false);
const loggingOut = ref(false);
const profileDropdownRef = ref<HTMLElement | null>(null);

const currentRole = computed<UserRoleSlug | null>(() => user.value?.role ?? null);
const dashboardRouteName = computed(() => user.value?.dashboard_route ?? 'dashboard');

const navItems = computed<NavItemConfig[]>(() => {
    const items: NavItemConfig[] = [
        {
            key: 'overview',
            label: 'Overview',
            icon: LayoutDashboard,
            href: route(dashboardRouteName.value),
            active: Boolean(route().current(dashboardRouteName.value)),
            disabled: false,
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'monitoring',
            label: 'Monitoring',
            icon: Activity,
            href: route('manage.monitoring.index'),
            active: Boolean(route().current('manage.monitoring.*')),
            disabled: false,
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'reservations',
            label: 'Reservations',
            icon: CalendarClock,
            href: route('manage.reservations.index'),
            active: Boolean(route().current('manage.reservations.*')),
            disabled: false,
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'tables',
            label: 'Tables',
            icon: Armchair,
            href: route('manage.tables.index'),
            active: Boolean(route().current('manage.tables.*')),
            disabled: false,
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'cameras',
            label: 'Cameras & ROI',
            icon: Video,
            href: route('manage.cameras.index'),
            active: Boolean(route().current('manage.cameras.*')),
            disabled: false,
            roles: ['owner', 'admin'],
        },
        {
            key: 'menu',
            label: 'Menu Management',
            icon: UtensilsCrossed,
            href: route('manage.products.index'),
            active: Boolean(route().current('manage.products.*') || route().current('manage.categories.*')),
            disabled: false,
            roles: ['owner', 'admin'],
        },
        {
            key: 'reports',
            label: 'Reports',
            icon: BarChart3,
            href: route('manage.reports.index'),
            active: Boolean(route().current('manage.reports.*')),
            disabled: false,
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'users',
            label: 'Users & Roles',
            icon: Users,
            href: route('manage.users.index'),
            active: Boolean(route().current('manage.users.*')),
            disabled: false,
            roles: ['owner', 'admin'],
        },
        {
            key: 'settings',
            label: 'Settings',
            icon: Settings,
            href: route('manage.settings.edit'),
            active: Boolean(route().current('manage.settings.*')),
            disabled: false,
            roles: ['owner', 'admin'],
        },
    ];

    if (!currentRole.value) return [];
    return items.filter((item) => item.roles.includes(currentRole.value as UserRoleSlug));
});

const userInitials = computed(() => {
    const name = user.value?.name?.trim() || 'C';
    const parts = name.split(/\s+/).filter(Boolean);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
});

const handleLogout = () => {
    if (loggingOut.value) return;
    loggingOut.value = true;
    profileMenuOpen.value = false;
    mobileSidebarOpen.value = false;

    router.post(
        route('logout'),
        {},
        {
            onFinish: () => {
                loggingOut.value = false;
            },
        }
    );
};

const handleKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') {
        mobileSidebarOpen.value = false;
        profileMenuOpen.value = false;
    }
};

const handleDocumentClick = (e: MouseEvent) => {
    if (
        profileMenuOpen.value &&
        profileDropdownRef.value &&
        !profileDropdownRef.value.contains(e.target as Node)
    ) {
        profileMenuOpen.value = false;
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    document.addEventListener('click', handleDocumentClick);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('click', handleDocumentClick);
});
</script>

<template>
    <div class="min-h-screen w-full overflow-x-hidden bg-cafien-cream text-cafien-ink">
        <!-- Mobile Backdrop -->
        <Transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileSidebarOpen"
                class="fixed inset-0 z-40 bg-cafien-espresso/60 backdrop-blur-[2px] lg:hidden"
                aria-hidden="true"
                @click="mobileSidebarOpen = false"
            />
        </Transition>

        <!-- Mobile Slide-Over Sidebar -->
        <Transition
            enter-active-class="transition-transform duration-200 ease-out"
            enter-from-class="-translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="transition-transform duration-150 ease-in"
            leave-from-class="translate-x-0"
            leave-to-class="-translate-x-full"
        >
            <aside
                v-if="mobileSidebarOpen"
                aria-label="Mobile navigation"
                class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-cafien-espresso text-cafien-offwhite shadow-cafien-lg lg:hidden"
            >
                <div class="flex items-center justify-between border-b border-cafien-offwhite/10 px-5 py-4">
                    <Link :href="route(dashboardRouteName)" @click="mobileSidebarOpen = false">
                        <BrandLogo variant="light" subtitle="Workspace" />
                    </Link>
                    <button
                        type="button"
                        aria-label="Close navigation menu"
                        class="rounded-lg p-2 text-cafien-cream/80 transition hover:bg-cafien-roast hover:text-cafien-offwhite focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        @click="mobileSidebarOpen = false"
                    >
                        <X class="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>

                <nav class="flex-1 space-y-1 overflow-y-auto px-3.5 py-4">
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-cafien-cream/45">
                        Navigation
                    </p>
                    <SidebarNavItem
                        v-for="item in navItems"
                        :key="item.key"
                        :label="item.label"
                        :icon="item.icon"
                        :href="item.href"
                        :active="item.active"
                        :disabled="item.disabled"
                        :badge="item.badge"
                        @navigate="mobileSidebarOpen = false"
                    />
                </nav>

                <div class="border-t border-cafien-offwhite/10 p-3.5 space-y-1">
                    <SidebarNavItem
                        label="Account Profile"
                        :icon="User"
                        :href="route('profile.edit')"
                        :active="Boolean(route().current('profile.edit'))"
                        @navigate="mobileSidebarOpen = false"
                    />
                    <button
                        type="button"
                        :disabled="loggingOut"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-cafien-cream/85 transition hover:bg-cafien-roast hover:text-cafien-offwhite focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:cursor-not-allowed disabled:opacity-50"
                        @click="handleLogout"
                    >
                        <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>{{ loggingOut ? 'Signing out...' : 'Sign out' }}</span>
                    </button>
                </div>
            </aside>
        </Transition>

        <!-- Desktop Fixed Left Sidebar -->
        <aside
            aria-label="Sidebar navigation"
            class="fixed inset-y-0 left-0 z-30 hidden flex-col bg-cafien-espresso text-cafien-offwhite transition-[width] duration-200 lg:flex"
            :class="sidebarCollapsed ? 'w-20' : 'w-64'"
        >
            <div
                class="flex h-16 items-center border-b border-cafien-offwhite/10 px-4"
                :class="sidebarCollapsed ? 'justify-center' : 'justify-between'"
            >
                <Link
                    :href="route(dashboardRouteName)"
                    class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                >
                    <BrandLogo
                        variant="light"
                        :compact="sidebarCollapsed"
                        :subtitle="sidebarCollapsed ? '' : 'Workspace'"
                    />
                </Link>

                <button
                    v-if="!sidebarCollapsed"
                    type="button"
                    aria-label="Collapse sidebar"
                    class="rounded-lg p-1.5 text-cafien-cream/70 transition hover:bg-cafien-roast hover:text-cafien-offwhite focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    @click="sidebarCollapsed = true"
                >
                    <PanelLeftClose class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <div v-if="sidebarCollapsed" class="flex justify-center border-b border-cafien-offwhite/10 py-2">
                <button
                    type="button"
                    aria-label="Expand sidebar"
                    class="rounded-lg p-2 text-cafien-cream/75 transition hover:bg-cafien-roast hover:text-cafien-offwhite focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    @click="sidebarCollapsed = false"
                >
                    <PanelLeftOpen class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <p
                    v-if="!sidebarCollapsed"
                    class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-cafien-cream/45"
                >
                    Operations
                </p>
                <SidebarNavItem
                    v-for="item in navItems"
                    :key="item.key"
                    :label="item.label"
                    :icon="item.icon"
                    :href="item.href"
                    :active="item.active"
                    :disabled="item.disabled"
                    :badge="item.badge"
                    :collapsed="sidebarCollapsed"
                />
            </nav>

            <div class="border-t border-cafien-offwhite/10 p-3 space-y-1">
                <SidebarNavItem
                    label="Account Profile"
                    :icon="User"
                    :href="route('profile.edit')"
                    :active="Boolean(route().current('profile.edit'))"
                    :collapsed="sidebarCollapsed"
                />
                <button
                    type="button"
                    :disabled="loggingOut"
                    :title="sidebarCollapsed ? 'Sign out' : undefined"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-cafien-cream/85 transition hover:bg-cafien-roast hover:text-cafien-offwhite focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:cursor-not-allowed disabled:opacity-50"
                    :class="sidebarCollapsed ? 'justify-center px-2.5' : ''"
                    @click="handleLogout"
                >
                    <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span v-if="!sidebarCollapsed">{{ loggingOut ? 'Signing out...' : 'Sign out' }}</span>
                </button>
            </div>
        </aside>

        <!-- Main Column -->
        <div
            class="flex min-h-screen flex-col transition-[padding] duration-200"
            :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'"
        >
            <!-- Topbar -->
            <header
                class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-cafien-cream-deep bg-cafien-offwhite/95 px-4 backdrop-blur-sm sm:px-6 lg:px-8"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        aria-label="Open navigation menu"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-cafien-cream-deep bg-cafien-offwhite text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel lg:hidden"
                        @click="mobileSidebarOpen = true"
                    >
                        <Menu class="h-5 w-5" aria-hidden="true" />
                    </button>

                    <div class="min-w-0">
                        <nav aria-label="Breadcrumb" class="hidden items-center gap-1.5 text-xs text-cafien-muted sm:flex">
                            <span>Cafien</span>
                            <span aria-hidden="true">/</span>
                            <span class="font-medium text-cafien-roast">{{ props.breadcrumb }}</span>
                        </nav>
                        <h1 class="truncate text-base font-bold text-cafien-espresso sm:text-lg">
                            {{ props.title }}
                        </h1>
                    </div>
                </div>

                <!-- Profile & Role Controls -->
                <div v-if="user" ref="profileDropdownRef" class="relative flex items-center gap-2.5 sm:gap-3">
                    <RoleBadge :role="user.role" :label="user.role_label" class="hidden sm:inline-flex" />

                    <button
                        type="button"
                        :aria-expanded="profileMenuOpen"
                        aria-haspopup="menu"
                        class="flex items-center gap-2.5 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-2.5 py-1.5 text-left transition hover:border-cafien-caramel/50 hover:bg-cafien-cream/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        @click="profileMenuOpen = !profileMenuOpen"
                    >
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cafien-espresso text-xs font-bold text-cafien-offwhite"
                            aria-hidden="true"
                        >
                            {{ userInitials }}
                        </span>
                        <span class="hidden max-w-[140px] flex-col md:flex">
                            <span class="truncate text-xs font-semibold text-cafien-ink">
                                {{ user.name }}
                            </span>
                            <span class="truncate text-[11px] text-cafien-muted">
                                {{ user.email }}
                            </span>
                        </span>
                        <ChevronDown
                            class="h-4 w-4 text-cafien-muted transition-transform"
                            :class="profileMenuOpen ? 'rotate-180' : ''"
                            aria-hidden="true"
                        />
                    </button>

                    <Transition
                        enter-active-class="transition duration-150 ease-out"
                        enter-from-class="scale-95 opacity-0"
                        enter-to-class="scale-100 opacity-100"
                        leave-active-class="transition duration-100 ease-in"
                        leave-from-class="scale-100 opacity-100"
                        leave-to-class="scale-95 opacity-0"
                    >
                        <div
                            v-if="profileMenuOpen"
                            role="menu"
                            class="absolute right-0 top-full mt-2 w-60 origin-top-right rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-1.5 shadow-cafien-md"
                        >
                            <div class="border-b border-cafien-cream-deep px-3 py-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-semibold text-cafien-ink">{{ user.name }}</p>
                                    <RoleBadge :role="user.role" :label="user.role_label" />
                                </div>
                                <p class="mt-0.5 truncate text-xs text-cafien-muted">{{ user.email }}</p>
                            </div>

                            <div class="py-1">
                                <Link
                                    role="menuitem"
                                    :href="route(dashboardRouteName)"
                                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-cafien-ink transition hover:bg-cafien-cream focus:outline-none focus-visible:bg-cafien-cream"
                                    @click="profileMenuOpen = false"
                                >
                                    <LayoutDashboard class="h-4 w-4 text-cafien-muted" aria-hidden="true" />
                                    Dashboard Overview
                                </Link>
                                <Link
                                    role="menuitem"
                                    :href="route('profile.edit')"
                                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-cafien-ink transition hover:bg-cafien-cream focus:outline-none focus-visible:bg-cafien-cream"
                                    @click="profileMenuOpen = false"
                                >
                                    <User class="h-4 w-4 text-cafien-muted" aria-hidden="true" />
                                    Account Profile
                                </Link>
                                <Link
                                    role="menuitem"
                                    :href="route('home')"
                                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-cafien-ink transition hover:bg-cafien-cream focus:outline-none focus-visible:bg-cafien-cream"
                                    @click="profileMenuOpen = false"
                                >
                                    <ExternalLink class="h-4 w-4 text-cafien-muted" aria-hidden="true" />
                                    Public Website
                                </Link>
                            </div>

                            <div class="border-t border-cafien-cream-deep pt-1">
                                <button
                                    type="button"
                                    role="menuitem"
                                    :disabled="loggingOut"
                                    class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-cafien-danger transition hover:bg-cafien-danger-soft focus:outline-none focus-visible:bg-cafien-danger-soft disabled:opacity-50"
                                    @click="handleLogout"
                                >
                                    <LogOut class="h-4 w-4" aria-hidden="true" />
                                    {{ loggingOut ? 'Signing out...' : 'Sign out' }}
                                </button>
                            </div>
                        </div>
                    </Transition>
                </div>
            </header>

            <!-- Flash Messages -->
            <div v-if="flash?.status || flash?.error" class="px-4 pt-4 sm:px-6 lg:px-8">
                <div
                    v-if="flash?.status"
                    role="status"
                    class="rounded-xl border border-cafien-success/25 bg-cafien-success-soft px-4 py-3 text-sm font-medium text-cafien-success"
                >
                    {{ flash.status }}
                </div>
                <div
                    v-if="flash?.error"
                    role="alert"
                    class="rounded-xl border border-cafien-danger/25 bg-cafien-danger-soft px-4 py-3 text-sm font-medium text-cafien-danger"
                >
                    {{ flash.error }}
                </div>
            </div>

            <!-- Main Content -->
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
