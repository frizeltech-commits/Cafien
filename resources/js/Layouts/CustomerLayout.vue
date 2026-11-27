<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Home, LogOut, Menu, User, X } from 'lucide-vue-next';
import BrandLogo from '@/Components/BrandLogo.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import type { SharedPageProps } from '@/types';

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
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
</script>

<template>
    <div class="min-h-screen w-full overflow-x-hidden bg-cafien-cream text-cafien-ink flex flex-col">
        <header class="sticky top-0 z-20 border-b border-cafien-cream-deep bg-cafien-offwhite/95 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('home')"
                    class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                >
                    <BrandLogo variant="dark" subtitle="Guest Portal" />
                </Link>

                <nav aria-label="Customer navigation" class="hidden items-center gap-2 md:flex">
                    <Link
                        :href="route('customer.dashboard')"
                        class="rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        :class="
                            route().current('customer.dashboard')
                                ? 'bg-cafien-espresso text-cafien-offwhite'
                                : 'text-cafien-ink hover:bg-cafien-cream'
                        "
                    >
                        My Account
                    </Link>
                    <Link
                        :href="route('profile.edit')"
                        class="rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        :class="
                            route().current('profile.edit')
                                ? 'bg-cafien-espresso text-cafien-offwhite'
                                : 'text-cafien-ink hover:bg-cafien-cream'
                        "
                    >
                        Profile
                    </Link>
                    <Link
                        :href="route('home')"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-medium text-cafien-muted transition hover:bg-cafien-cream hover:text-cafien-espresso focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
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
                        class="inline-flex items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm font-medium text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-50"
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
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-cafien-cream-deep text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel md:hidden"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <X v-if="mobileMenuOpen" class="h-5 w-5" aria-hidden="true" />
                    <Menu v-else class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>

            <!-- Mobile Nav Drawer -->
            <div
                v-if="mobileMenuOpen"
                class="border-t border-cafien-cream-deep bg-cafien-offwhite px-4 py-4 space-y-1.5 md:hidden"
            >
                <div v-if="user" class="flex items-center justify-between px-3 pb-3 border-b border-cafien-cream-deep">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-cafien-ink">{{ user.name }}</p>
                        <p class="truncate text-xs text-cafien-muted">{{ user.email }}</p>
                    </div>
                    <RoleBadge :role="user.role" :label="user.role_label" />
                </div>

                <Link
                    :href="route('customer.dashboard')"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-cafien-ink hover:bg-cafien-cream"
                    @click="mobileMenuOpen = false"
                >
                    <User class="h-4 w-4 text-cafien-muted" aria-hidden="true" />
                    My Account
                </Link>
                <Link
                    :href="route('profile.edit')"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-cafien-ink hover:bg-cafien-cream"
                    @click="mobileMenuOpen = false"
                >
                    <User class="h-4 w-4 text-cafien-muted" aria-hidden="true" />
                    Profile Settings
                </Link>
                <Link
                    :href="route('home')"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-cafien-ink hover:bg-cafien-cream"
                    @click="mobileMenuOpen = false"
                >
                    <Home class="h-4 w-4 text-cafien-muted" aria-hidden="true" />
                    Back to Cafien Website
                </Link>
                <button
                    type="button"
                    :disabled="loggingOut"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-cafien-danger hover:bg-cafien-danger-soft disabled:opacity-50"
                    @click="handleLogout"
                >
                    <LogOut class="h-4 w-4" aria-hidden="true" />
                    {{ loggingOut ? 'Signing out...' : 'Sign out' }}
                </button>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            <slot />
        </main>

        <footer class="border-t border-cafien-cream-deep bg-cafien-offwhite/60 py-6 text-center text-xs text-cafien-muted">
            &copy; {{ new Date().getFullYear() }} Cafien Specialty Coffee House.
        </footer>
    </div>
</template>
