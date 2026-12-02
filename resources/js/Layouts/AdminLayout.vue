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
import Toast from '@/Components/Toast.vue';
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
    group: 'operations' | 'catalog' | 'system';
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
const mobileTriggerRef = ref<HTMLButtonElement | null>(null);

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
            group: 'operations',
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'monitoring',
            label: 'Monitoring',
            icon: Activity,
            href: route('manage.monitoring.index'),
            active: Boolean(route().current('manage.monitoring.*')),
            group: 'operations',
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'reservations',
            label: 'Reservations',
            icon: CalendarClock,
            href: route('manage.reservations.index'),
            active: Boolean(route().current('manage.reservations.*')),
            group: 'operations',
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'tables',
            label: 'Tables',
            icon: Armchair,
            href: route('manage.tables.index'),
            active: Boolean(route().current('manage.tables.*')),
            group: 'operations',
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'cameras',
            label: 'Cameras & ROI',
            icon: Video,
            href: route('manage.cameras.index'),
            active: Boolean(route().current('manage.cameras.*')),
            group: 'catalog',
            roles: ['owner', 'admin'],
        },
        {
            key: 'menu',
            label: 'Menu Management',
            icon: UtensilsCrossed,
            href: route('manage.products.index'),
            active: Boolean(route().current('manage.products.*') || route().current('manage.categories.*')),
            group: 'catalog',
            roles: ['owner', 'admin'],
        },
        {
            key: 'reports',
            label: 'Reports',
            icon: BarChart3,
            href: route('manage.reports.index'),
            active: Boolean(route().current('manage.reports.*')),
            group: 'system',
            roles: ['owner', 'admin', 'staff'],
        },
        {
            key: 'users',
            label: 'Users & Roles',
            icon: Users,
            href: route('manage.users.index'),
            active: Boolean(route().current('manage.users.*')),
            group: 'system',
            roles: ['owner', 'admin'],
        },
        {
            key: 'settings',
            label: 'Settings',
            icon: Settings,
            href: route('manage.settings.edit'),
            active: Boolean(route().current('manage.settings.*')),
            group: 'system',
            roles: ['owner', 'admin'],
        },
    ];

    if (!currentRole.value) return [];
    return items.filter((item) => item.roles.includes(currentRole.value as UserRoleSlug));
});

const groupedNav = computed(() => {
    const groups: Array<{ id: string; label: string; items: NavItemConfig[] }> = [
        { id: 'operations', label: 'Operasional', items: navItems.value.filter((i) => i.group === 'operations') },
        { id: 'catalog', label: 'Katalog & Kamera', items: navItems.value.filter((i) => i.group === 'catalog') },
        { id: 'system', label: 'Laporan & Sistem', items: navItems.value.filter((i) => i.group === 'system') },
    ];
    return groups.filter((g) => g.items.length > 0);
});

const userInitials = computed(() => {
    const name = user.value?.name?.trim() || 'C';
    const parts = name.split(/\s+/).filter(Boolean);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
});

const closeMobileSidebar = () => {
    mobileSidebarOpen.value = false;
    mobileTriggerRef.value?.focus();
};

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
        if (mobileSidebarOpen.value) closeMobileSidebar();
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
    <div class="min-h-screen w-full overflow-x-hidden bg-[#FAFFFB] text-slate-900">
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
                class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[2px] lg:hidden"
                aria-hidden="true"
                @click="closeMobileSidebar"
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
                class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-brand-900 text-white shadow-lifted lg:hidden"
            >
                <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
                    <Link :href="route(dashboardRouteName)" @click="mobileSidebarOpen = false">
                        <BrandLogo variant="light" subtitle="Workspace" />
                    </Link>
                    <button
                        type="button"
                        aria-label="Tutup menu navigasi"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-brand-100/85 transition hover:bg-brand-800 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                        @click="closeMobileSidebar"
                    >
                        <X class="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>

                <nav class="flex-1 space-y-5 overflow-y-auto px-3.5 py-4">
                    <div v-for="group in groupedNav" :key="group.id" class="space-y-1">
                        <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-brand-200/65">
                            {{ group.label }}
                        </p>
                        <SidebarNavItem
                            v-for="item in group.items"
                            :key="item.key"
                            :label="item.label"
                            :icon="item.icon"
                            :href="item.href"
                            :active="item.active"
                            :disabled="item.disabled"
                            :badge="item.badge"
                            @navigate="mobileSidebarOpen = false"
                        />
                    </div>
                </nav>

                <div class="space-y-1 border-t border-white/10 p-3.5">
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
                        class="flex min-h-[44px] w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-brand-100/85 transition hover:bg-brand-800 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:opacity-50"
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
            class="fixed inset-y-0 left-0 z-30 hidden flex-col bg-brand-900 text-white transition-[width] duration-200 lg:flex"
            :class="sidebarCollapsed ? 'w-20' : 'w-64'"
        >
            <div
                class="flex h-[72px] items-center border-b border-white/10 px-4"
                :class="sidebarCollapsed ? 'justify-center' : 'justify-between'"
            >
                <Link
                    :href="route(dashboardRouteName)"
                    class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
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
                    :aria-expanded="!sidebarCollapsed"
                    aria-label="Ciutkan sidebar"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-brand-100/75 transition hover:bg-brand-800 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                    @click="sidebarCollapsed = true"
                >
                    <PanelLeftClose class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <div v-if="sidebarCollapsed" class="flex justify-center border-b border-white/10 py-2">
                <button
                    type="button"
                    :aria-expanded="!sidebarCollapsed"
                    aria-label="Perluas sidebar"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-brand-100/80 transition hover:bg-brand-800 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                    @click="sidebarCollapsed = false"
                >
                    <PanelLeftOpen class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                <div v-for="group in groupedNav" :key="group.id" class="space-y-1">
                    <p
                        v-if="!sidebarCollapsed"
                        class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-brand-200/65"
                    >
                        {{ group.label }}
                    </p>
                    <SidebarNavItem
                        v-for="item in group.items"
                        :key="item.key"
                        :label="item.label"
                        :icon="item.icon"
                        :href="item.href"
                        :active="item.active"
                        :disabled="item.disabled"
                        :badge="item.badge"
                        :collapsed="sidebarCollapsed"
                    />
                </div>
            </nav>

            <div class="space-y-1 border-t border-white/10 p-3">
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
                    :aria-label="sidebarCollapsed ? 'Sign out' : undefined"
                    class="flex min-h-[44px] w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-brand-100/85 transition hover:bg-brand-800 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:opacity-50"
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
                class="sticky top-0 z-20 flex h-[72px] items-center justify-between gap-4 border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur-sm sm:px-6 lg:px-8"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        ref="mobileTriggerRef"
                        type="button"
                        :aria-expanded="mobileSidebarOpen"
                        aria-label="Buka menu navigasi"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-800 transition hover:border-brand-300 hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 lg:hidden"
                        @click="mobileSidebarOpen = true"
                    >
                        <Menu class="h-5 w-5" aria-hidden="true" />
                    </button>

                    <div class="min-w-0">
                        <nav aria-label="Breadcrumb" class="hidden items-center gap-1.5 text-xs text-slate-500 sm:flex">
                            <span>Cafien</span>
                            <span aria-hidden="true">/</span>
                            <span class="font-medium text-brand-800">{{ props.breadcrumb }}</span>
                        </nav>
                        <h1 class="truncate text-base font-bold text-slate-900 sm:text-lg">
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
                        class="flex min-h-[44px] items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-left transition hover:border-brand-300 hover:bg-brand-50/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                        @click="profileMenuOpen = !profileMenuOpen"
                    >
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-900 text-xs font-bold text-white"
                            aria-hidden="true"
                        >
                            {{ userInitials }}
                        </span>
                        <span class="hidden max-w-[140px] flex-col md:flex">
                            <span class="truncate text-xs font-semibold text-slate-900">
                                {{ user.name }}
                            </span>
                            <span class="truncate text-[11px] text-slate-500">
                                {{ user.email }}
                            </span>
                        </span>
                        <ChevronDown
                            class="h-4 w-4 text-slate-500 transition-transform"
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
                            class="absolute right-0 top-full mt-2 w-60 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 shadow-lifted"
                        >
                            <div class="border-b border-slate-100 px-3 py-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ user.name }}</p>
                                    <RoleBadge :role="user.role" :label="user.role_label" />
                                </div>
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ user.email }}</p>
                            </div>

                            <div class="py-1">
                                <Link
                                    role="menuitem"
                                    :href="route(dashboardRouteName)"
                                    class="flex min-h-[40px] items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-slate-700 transition hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus-visible:bg-brand-50"
                                    @click="profileMenuOpen = false"
                                >
                                    <LayoutDashboard class="h-4 w-4 text-slate-500" aria-hidden="true" />
                                    Dashboard Overview
                                </Link>
                                <Link
                                    role="menuitem"
                                    :href="route('profile.edit')"
                                    class="flex min-h-[40px] items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-slate-700 transition hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus-visible:bg-brand-50"
                                    @click="profileMenuOpen = false"
                                >
                                    <User class="h-4 w-4 text-slate-500" aria-hidden="true" />
                                    Account Profile
                                </Link>
                                <Link
                                    role="menuitem"
                                    :href="route('home')"
                                    class="flex min-h-[40px] items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-slate-700 transition hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus-visible:bg-brand-50"
                                    @click="profileMenuOpen = false"
                                >
                                    <ExternalLink class="h-4 w-4 text-slate-500" aria-hidden="true" />
                                    Public Website
                                </Link>
                            </div>

                            <div class="border-t border-slate-100 pt-1">
                                <button
                                    type="button"
                                    role="menuitem"
                                    :disabled="loggingOut"
                                    class="flex min-h-[40px] w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-cafien-danger transition hover:bg-red-50 focus:outline-none focus-visible:bg-red-50 disabled:opacity-50"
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

            <!-- Inline Flash Messages + Floating Toast -->
            <div v-if="flash?.status || flash?.error" class="px-4 pt-4 sm:px-6 lg:px-8">
                <div
                    v-if="flash?.status"
                    role="status"
                    class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800"
                >
                    {{ flash.status }}
                </div>
                <div
                    v-if="flash?.error"
                    role="alert"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-cafien-danger"
                >
                    {{ flash.error }}
                </div>
            </div>

            <!-- Main Content -->
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <Transition name="cafien-page" appear>
                    <div :key="page.url">
                        <slot />
                    </div>
                </Transition>
            </main>

            <Toast :message="flash?.status" variant="success" />
            <Toast :message="flash?.error" variant="error" />
        </div>
    </div>
</template>
