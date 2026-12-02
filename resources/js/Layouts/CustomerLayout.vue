<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Home, LogOut, Menu, User, X } from 'lucide-vue-next';
import BrandLogo from '@/Components/BrandLogo.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import Toast from '@/Components/Toast.vue';
import type { SharedPageProps } from '@/types';

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);
const mobileMenuOpen = ref(false);
const loggingOut = ref(false);

const handleLogout = () => {
    if (loggingOut.value) return;
    loggingOut.value = true;
    mobileMenuOpen.value = false;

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

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && mobileMenuOpen.value) {
        mobileMenuOpen.value = false;
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div class="flex min-h-screen w-full flex-col overflow-x-hidden bg-[#FAFFFB] text-slate-900">
        <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
            <div class="mx-auto flex h-[72px] max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('home')"
                    class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                >
                    <BrandLogo variant="dark" subtitle="Guest Portal" />
                </Link>

                <nav aria-label="Customer navigation" class="hidden items-center gap-1.5 md:flex">
                    <Link
                        :href="route('customer.dashboard')"
                        class="inline-flex min-h-[40px] items-center rounded-xl px-3.5 py-2 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                        :class="
                            route().current('customer.dashboard')
                                ? 'bg-brand-700 font-semibold text-white'
                                : 'font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-800'
                        "
                    >
                        My Account
                    </Link>
                    <Link
                        :href="route('profile.edit')"
                        class="inline-flex min-h-[40px] items-center rounded-xl px-3.5 py-2 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                        :class="
                            route().current('profile.edit')
                                ? 'bg-brand-700 font-semibold text-white'
                                : 'font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-800'
                        "
                    >
                        Profile
                    </Link>
                    <Link
                        :href="route('home')"
                        class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                    >
                        <Home class="h-4 w-4" aria-hidden="true" />
                        Cafien Website
                    </Link>
                </nav>

                <div class="hidden items-center gap-3 md:flex">
                    <RoleBadge v-if="user" :role="user.role" :label="user.role_label" />
                    <button
                        type="button"
                        :disabled="loggingOut"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-800 transition hover:border-brand-300 hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 disabled:opacity-50"
                        @click="handleLogout"
                    >
                        <LogOut class="h-4 w-4" aria-hidden="true" />
                        {{ loggingOut ? 'Signing out...' : 'Sign out' }}
                    </button>
                </div>

                <button
                    type="button"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="Toggle navigation menu"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-800 transition hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 md:hidden"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <X v-if="mobileMenuOpen" class="h-5 w-5" aria-hidden="true" />
                    <Menu v-else class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>

            <!-- Mobile Nav Drawer -->
            <Transition name="cafien-drawer">
                <div
                    v-if="mobileMenuOpen"
                    class="space-y-1.5 border-t border-slate-200 bg-white px-4 py-4 md:hidden"
                >
                    <div v-if="user" class="flex items-center justify-between border-b border-slate-100 px-3 pb-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ user.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ user.email }}</p>
                        </div>
                        <RoleBadge :role="user.role" :label="user.role_label" />
                    </div>

                    <Link
                        :href="route('customer.dashboard')"
                        class="flex min-h-[44px] items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-800 transition hover:bg-brand-50"
                        @click="mobileMenuOpen = false"
                    >
                        <User class="h-4 w-4 text-slate-500" aria-hidden="true" />
                        My Account
                    </Link>
                    <Link
                        :href="route('profile.edit')"
                        class="flex min-h-[44px] items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-800 transition hover:bg-brand-50"
                        @click="mobileMenuOpen = false"
                    >
                        <User class="h-4 w-4 text-slate-500" aria-hidden="true" />
                        Profile Settings
                    </Link>
                    <Link
                        :href="route('home')"
                        class="flex min-h-[44px] items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-800 transition hover:bg-brand-50"
                        @click="mobileMenuOpen = false"
                    >
                        <Home class="h-4 w-4 text-slate-500" aria-hidden="true" />
                        Back to Cafien Website
                    </Link>
                    <button
                        type="button"
                        :disabled="loggingOut"
                        class="flex min-h-[44px] w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-cafien-danger transition hover:bg-red-50 disabled:opacity-50"
                        @click="handleLogout"
                    >
                        <LogOut class="h-4 w-4" aria-hidden="true" />
                        {{ loggingOut ? 'Signing out...' : 'Sign out' }}
                    </button>
                </div>
            </Transition>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            <Transition name="cafien-page" appear>
                <div :key="page.url">
                    <slot />
                </div>
            </Transition>
        </main>

        <Toast :message="flash?.status" variant="success" />
        <Toast :message="flash?.error" variant="error" />

        <footer class="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-500">
            &copy; {{ new Date().getFullYear() }} Cafien Specialty Coffee House.
        </footer>
    </div>
</template>
