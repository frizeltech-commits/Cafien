<script setup>
import { ref } from 'vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link } from '@inertiajs/vue3';
import { ChevronDown, Menu, X } from 'lucide-vue-next';

const showingNavigationDropdown = ref(false);
</script>

<template>
    <div class="min-h-screen bg-[#FAFFFB] text-slate-900">
        <nav class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-[72px] justify-between">
                    <div class="flex items-center gap-8">
                        <Link
                            :href="route('dashboard')"
                            class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                        >
                            <BrandLogo variant="dark" />
                        </Link>

                        <div class="hidden items-center gap-1 sm:flex">
                            <NavLink :href="route('dashboard')" :active="route().current('dashboard')">
                                Dashboard
                            </NavLink>
                        </div>
                    </div>

                    <div class="hidden sm:ml-6 sm:flex sm:items-center">
                        <div class="relative ml-3">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                                    >
                                        <span>{{ $page.props.auth.user.name }}</span>
                                        <ChevronDown class="h-4 w-4 text-slate-500" aria-hidden="true" />
                                    </button>
                                </template>

                                <template #content>
                                    <DropdownLink :href="route('profile.edit')"> Profile </DropdownLink>
                                    <DropdownLink :href="route('logout')" method="post" as="button">
                                        Log Out
                                    </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>
                    </div>

                    <div class="-mr-2 flex items-center sm:hidden">
                        <button
                            type="button"
                            :aria-expanded="showingNavigationDropdown"
                            aria-label="Toggle menu"
                            class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 transition hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                        >
                            <X v-if="showingNavigationDropdown" class="h-5 w-5" aria-hidden="true" />
                            <Menu v-else class="h-5 w-5" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </div>

            <div v-show="showingNavigationDropdown" class="border-t border-slate-200 bg-white px-4 py-3 sm:hidden">
                <div class="space-y-1">
                    <ResponsiveNavLink :href="route('dashboard')" :active="route().current('dashboard')">
                        Dashboard
                    </ResponsiveNavLink>
                </div>

                <div class="mt-3 border-t border-slate-200 pt-3">
                    <div class="px-2">
                        <div class="text-sm font-semibold text-slate-900">
                            {{ $page.props.auth.user.name }}
                        </div>
                        <div class="text-xs text-slate-500">{{ $page.props.auth.user.email }}</div>
                    </div>

                    <div class="mt-2 space-y-1">
                        <ResponsiveNavLink :href="route('profile.edit')"> Profile </ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('logout')" method="post" as="button">
                            Log Out
                        </ResponsiveNavLink>
                    </div>
                </div>
            </div>
        </nav>

        <header v-if="$slots.header" class="border-b border-brand-100 bg-brand-50/60">
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <main>
            <slot />
        </main>
    </div>
</template>
