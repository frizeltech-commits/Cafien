<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import BrandLogo from '@/Components/BrandLogo.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import Toast from '@/Components/Toast.vue';
import type { SharedPageProps } from '@/types';

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const site = computed(() => page.props.site);
const flash = computed(() => page.props.flash);
const mobileMenuOpen = ref(false);
const isScrolled = ref(false);
const mobileMenuBtnRef = ref<HTMLButtonElement | null>(null);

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

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;
    mobileMenuBtnRef.value?.focus();
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && mobileMenuOpen.value) {
        closeMobileMenu();
    }
};

const onScroll = () => {
    isScrolled.value = window.scrollY > 12;
};

onMounted(() => {
    onScroll();
    window.addEventListener('keydown', onKeydown);
    window.addEventListener('scroll', onScroll, { passive: true });
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    window.removeEventListener('scroll', onScroll);
});
</script>

<template>
    <div class="flex min-h-screen w-full flex-col overflow-x-hidden bg-[#FAFFFB] text-slate-900">
        <!-- Sticky Public Navbar (single backdrop-blur surface per R-10, smooth scroll elevation) -->
        <header
            class="sticky top-0 z-30 border-b backdrop-blur-md transition-all duration-200"
            :class="
                isScrolled
                    ? 'border-slate-200 bg-white/95 shadow-soft'
                    : 'border-slate-200/70 bg-white/85'
            "
        >
            <div class="mx-auto flex h-[72px] max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('home')"
                    class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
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
                        class="inline-flex min-h-[40px] items-center rounded-xl px-3.5 py-2 text-sm transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                        :class="
                            item.active
                                ? 'bg-brand-50 font-semibold text-brand-800'
                                : 'font-medium text-slate-600 hover:bg-brand-50/70 hover:text-brand-800'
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
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-soft transition hover:bg-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2"
                        >
                            Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-flex min-h-[44px] items-center rounded-xl px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                        >
                            Masuk
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-soft transition hover:bg-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2"
                        >
                            Daftar
                        </Link>
                    </template>
                </div>

                <!-- Mobile Hamburger -->
                <button
                    ref="mobileMenuBtnRef"
                    type="button"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="Buka atau tutup menu navigasi"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-800 transition hover:border-brand-300 hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 md:hidden"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <X v-if="mobileMenuOpen" class="h-5 w-5" aria-hidden="true" />
                    <Menu v-else class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>

            <!-- Mobile Drawer -->
            <Transition name="cafien-drawer">
                <div
                    v-if="mobileMenuOpen"
                    class="space-y-1.5 border-t border-slate-200 bg-white px-4 py-4 md:hidden"
                >
                    <Link
                        v-for="item in navLinks"
                        :key="item.label"
                        :href="item.href"
                        :aria-current="item.active ? 'page' : undefined"
                        class="flex min-h-[44px] items-center rounded-xl px-3.5 py-2.5 text-sm transition"
                        :class="
                            item.active
                                ? 'bg-brand-50 font-semibold text-brand-800'
                                : 'font-medium text-slate-700 hover:bg-brand-50/70'
                        "
                        @click="mobileMenuOpen = false"
                    >
                        {{ item.label }}
                    </Link>

                    <div class="mt-3 flex flex-col gap-2 border-t border-slate-200 pt-3">
                        <template v-if="user">
                            <Link
                                :href="route(user.dashboard_route)"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition active:scale-[0.98]"
                                @click="mobileMenuOpen = false"
                            >
                                Buka Dashboard
                            </Link>
                        </template>
                        <template v-else>
                            <Link
                                :href="route('login')"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 transition hover:bg-brand-50 active:scale-[0.98]"
                                @click="mobileMenuOpen = false"
                            >
                                Masuk
                            </Link>
                            <Link
                                :href="route('register')"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition active:scale-[0.98]"
                                @click="mobileMenuOpen = false"
                            >
                                Daftar
                            </Link>
                        </template>
                    </div>
                </div>
            </Transition>
        </header>

        <!-- Main Page Content with smooth entrance transition -->
        <main class="flex-1">
            <Transition name="cafien-page" appear>
                <div :key="page.url">
                    <slot />
                </div>
            </Transition>
        </main>

        <!-- Global Flash Toasts -->
        <Toast :message="flash?.status" variant="success" />
        <Toast :message="flash?.error" variant="error" />

        <!-- Public Footer -->
        <footer class="border-t border-brand-800 bg-brand-900 text-brand-50">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-10 md:grid-cols-12">
                    <div class="space-y-4 md:col-span-5">
                        <BrandLogo variant="light" subtitle="Specialty Coffee House" />
                        <p class="max-w-sm text-sm leading-relaxed text-brand-100/80">
                            {{ site?.shop_description || 'Single-location specialty coffee house crafted for calm spaces and honest brewing.' }}
                        </p>
                    </div>

                    <div class="space-y-3 md:col-span-3">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-brand-300">
                            Navigasi
                        </h3>
                        <ul class="space-y-2 text-sm">
                            <li>
                                <Link :href="route('home')" class="text-brand-100/85 transition hover:text-white">
                                    Live Meja
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('public.menu.index')" class="text-brand-100/85 transition hover:text-white">
                                    Menu
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('public.reservation.index')" class="text-brand-100/85 transition hover:text-white">
                                    Reservasi
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('public.about')" class="text-brand-100/85 transition hover:text-white">
                                    Tentang Cafien
                                </Link>
                            </li>
                            <li>
                                <Link :href="route('public.contact')" class="text-brand-100/85 transition hover:text-white">
                                    Kontak &amp; Jam Buka
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div class="space-y-3 md:col-span-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-brand-300">
                            Kunjungi Kami
                        </h3>
                        <ul class="space-y-2 text-sm text-brand-100/85">
                            <li>
                                {{ site?.shop_address || 'Alamat belum dikonfigurasi oleh pengelola.' }}
                            </li>
                            <li v-if="site?.shop_phone">Telepon: {{ site.shop_phone }}</li>
                            <li v-if="site?.shop_email">Email: {{ site.shop_email }}</li>
                            <li v-if="site?.shop_instagram">Instagram: {{ site.shop_instagram }}</li>
                        </ul>
                    </div>
                </div>

                <div class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-white/15 pt-6 text-xs text-brand-100/70 sm:flex-row">
                    <p>&copy; {{ new Date().getFullYear() }} {{ site?.shop_name || 'Cafien' }}. All rights reserved.</p>
                    <p>Single-Location Specialty Coffee Platform</p>
                </div>
            </div>
        </footer>
    </div>
</template>
