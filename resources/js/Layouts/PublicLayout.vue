<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import BrandLogo from '@/Components/BrandLogo.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import type { SharedPageProps } from '@/types';

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const site = computed(() => page.props.site);
const mobileMenuOpen = ref(false);

const navLinks = computed(() => [
    { label: 'Live Meja', href: route('home'), active: Boolean(route().current('home') || route().current('public.occupancy.*')) },
    {
        label: 'Menu',
        href: route('public.menu.index'),
        active: Boolean(route().current('public.menu.*')),
    },
    {
        label: 'Reservasi',
        href: route('public.reservation.index'),
        active: Boolean(route().current('public.reservation.*')),
    },
    { label: 'Tentang', href: route('public.about'), active: Boolean(route().current('public.about')) },
    { label: 'Kontak', href: route('public.contact'), active: Boolean(route().current('public.contact')) },
]);
</script>

<template>
    <div class="flex min-h-screen w-full flex-col overflow-x-hidden bg-cafien-cream text-cafien-ink">
        <!-- Sticky Public Navbar -->
        <header class="sticky top-0 z-30 border-b border-cafien-cream-deep bg-cafien-offwhite/95 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('home')"
                    class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                >
                    <BrandLogo variant="dark" subtitle="Specialty Coffee" />
                </Link>

                <!-- Desktop Navigation -->
                <nav aria-label="Main navigation" class="hidden items-center gap-1 md:flex">
                    <Link
                        v-for="item in navLinks"
                        :key="item.label"
                        :href="item.href"
                        :aria-current="item.active ? 'page' : undefined"
                        class="rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        :class="
                            item.active
                                ? 'bg-cafien-cream text-cafien-espresso font-semibold'
                                : 'text-cafien-muted hover:bg-cafien-cream/70 hover:text-cafien-espresso'
                        "
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <!-- Desktop Auth Actions -->
                <div class="hidden items-center gap-2.5 md:flex">
                    <template v-if="user">
                        <RoleBadge :role="user.role" :label="user.role_label" />
                        <Link
                            :href="route(user.dashboard_route)"
                            class="inline-flex min-h-[40px] items-center rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-flex min-h-[40px] items-center rounded-xl px-4 py-2 text-sm font-semibold text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            Masuk
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-flex min-h-[40px] items-center rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            Daftar
                        </Link>
                    </template>
                </div>

                <!-- Mobile Hamburger -->
                <button
                    type="button"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="Toggle navigation menu"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-cafien-cream-deep text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel md:hidden"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <X v-if="mobileMenuOpen" class="h-5 w-5" aria-hidden="true" />
                    <Menu v-else class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>

            <!-- Mobile Drawer -->
            <div
                v-if="mobileMenuOpen"
                class="border-t border-cafien-cream-deep bg-cafien-offwhite px-4 py-4 space-y-1.5 md:hidden"
            >
                <Link
                    v-for="item in navLinks"
                    :key="item.label"
                    :href="item.href"
                    :aria-current="item.active ? 'page' : undefined"
                    class="block rounded-xl px-3.5 py-2.5 text-sm font-medium transition"
                    :class="
                        item.active
                            ? 'bg-cafien-cream text-cafien-espresso font-semibold'
                            : 'text-cafien-ink hover:bg-cafien-cream/70'
                    "
                    @click="mobileMenuOpen = false"
                >
                    {{ item.label }}
                </Link>

                <div class="mt-3 border-t border-cafien-cream-deep pt-3 flex flex-col gap-2">
                    <template v-if="user">
                        <Link
                            :href="route(user.dashboard_route)"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-cafien-espresso px-4 py-2.5 text-sm font-semibold text-cafien-offwhite"
                            @click="mobileMenuOpen = false"
                        >
                            Buka Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-2.5 text-sm font-semibold text-cafien-espresso"
                            @click="mobileMenuOpen = false"
                        >
                            Masuk
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-cafien-espresso px-4 py-2.5 text-sm font-semibold text-cafien-offwhite"
                            @click="mobileMenuOpen = false"
                        >
                            Daftar
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Main Page Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Public Footer -->
        <footer class="border-t border-cafien-roast/30 bg-cafien-espresso text-cafien-cream">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-10 md:grid-cols-12">
                    <div class="space-y-4 md:col-span-5">
                        <BrandLogo variant="light" subtitle="Specialty Coffee House" />
                        <p class="max-w-sm text-sm leading-relaxed text-cafien-cream/75">
                            {{ site?.shop_description || 'Single-location specialty coffee house crafted for calm spaces and honest brewing.' }}
                        </p>
                    </div>

                    <div class="space-y-3 md:col-span-3">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel">
                            Explore
                        </h3>
                        <ul class="space-y-2 text-sm">
                            <li>
                                <Link :href="route('home')" class="text-cafien-cream/80 transition hover:text-cafien-offwhite">
                                    Home
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('public.menu.index')" class="text-cafien-cream/80 transition hover:text-cafien-offwhite">
                                    Menu
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('public.occupancy.index')" class="text-cafien-cream/80 transition hover:text-cafien-offwhite">
                                    Live Occupancy
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('public.about')" class="text-cafien-cream/80 transition hover:text-cafien-offwhite">
                                    About Cafien
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('public.contact')" class="text-cafien-cream/80 transition hover:text-cafien-offwhite">
                                    Contact &amp; Hours
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div class="space-y-3 md:col-span-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel">
                            Visit &amp; Contact
                        </h3>
                        <ul class="space-y-2 text-sm text-cafien-cream/80">
                            <li>
                                {{ site?.shop_address || 'Alamat belum dikonfigurasi oleh pengelola.' }}
                            </li>
                            <li v-if="site?.shop_phone">Phone: {{ site.shop_phone }}</li>
                            <li v-if="site?.shop_email">Email: {{ site.shop_email }}</li>
                            <li v-if="site?.shop_instagram">Instagram: {{ site.shop_instagram }}</li>
                        </ul>
                    </div>
                </div>

                <div class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-cafien-offwhite/15 pt-6 text-xs text-cafien-cream/65 sm:flex-row">
                    <p>&copy; {{ new Date().getFullYear() }} {{ site?.shop_name || 'Cafien' }}. All rights reserved.</p>
                    <p>Single-Location Specialty Coffee Platform</p>
                </div>
            </div>
        </footer>
    </div>
</template>
