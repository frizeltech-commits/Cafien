<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Clock, Coffee, MapPin, ShieldCheck } from 'lucide-vue-next';
import BrandLogo from '@/Components/BrandLogo.vue';
import type { SharedPageProps } from '@/types';

withDefaults(
    defineProps<{
        canLogin?: boolean;
        canRegister?: boolean;
    }>(),
    {
        canLogin: true,
        canRegister: true,
    }
);

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Specialty Coffee House" />

    <div class="min-h-screen w-full overflow-x-hidden bg-cafien-cream text-cafien-ink flex flex-col">
        <!-- Header -->
        <header class="border-b border-cafien-cream-deep bg-cafien-offwhite/90 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('home')"
                    class="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                >
                    <BrandLogo variant="dark" subtitle="Specialty Coffee" />
                </Link>

                <div v-if="canLogin" class="flex items-center gap-2.5 sm:gap-3">
                    <template v-if="user">
                        <Link
                            :href="route(user.dashboard_route)"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            <span>Go to Dashboard</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="rounded-xl px-4 py-2 text-sm font-semibold text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            Sign in
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="inline-flex items-center rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            Create account
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Hero -->
        <main class="flex-1">
            <section class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-12 lg:items-center lg:gap-12 lg:px-8 lg:py-20">
                <div class="space-y-6 lg:col-span-6">
                    <div class="inline-flex items-center gap-2 rounded-full border border-cafien-caramel/30 bg-cafien-offwhite px-3.5 py-1.5 text-xs font-semibold text-cafien-roast">
                        <Coffee class="h-3.5 w-3.5 text-cafien-caramel" aria-hidden="true" />
                        Single-Location Specialty Coffee Shop
                    </div>

                    <h1 class="text-4xl font-bold leading-tight tracking-tight text-cafien-espresso sm:text-5xl">
                        A better coffee experience starts here.
                    </h1>

                    <p class="max-w-xl text-base leading-relaxed text-cafien-muted sm:text-lg">
                        Welcome to Cafien. Enjoy carefully curated single-origin pours, warm minimalist spaces, and a connected hospitality platform built for our coffee house guests and team.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <Link
                            v-if="user"
                            :href="route(user.dashboard_route)"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-6 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            Open my workspace
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                        <template v-else>
                            <Link
                                v-if="canLogin"
                                :href="route('login')"
                                class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-6 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            >
                                Sign in to Cafien
                                <ArrowRight class="h-4 w-4" aria-hidden="true" />
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="inline-flex items-center rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-6 py-3.5 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            >
                                Create guest account
                            </Link>
                        </template>
                    </div>

                    <dl class="grid grid-cols-1 gap-4 border-t border-cafien-cream-deep pt-6 sm:grid-cols-3">
                        <div class="flex items-start gap-2.5">
                            <Clock class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel" aria-hidden="true" />
                            <div>
                                <dt class="text-xs font-semibold text-cafien-espresso">Daily Hours</dt>
                                <dd class="text-xs text-cafien-muted">07:00 – 22:00</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel" aria-hidden="true" />
                            <div>
                                <dt class="text-xs font-semibold text-cafien-espresso">Flagship House</dt>
                                <dd class="text-xs text-cafien-muted">Single-location space</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <ShieldCheck class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel" aria-hidden="true" />
                            <div>
                                <dt class="text-xs font-semibold text-cafien-espresso">Guest &amp; Team Portal</dt>
                                <dd class="text-xs text-cafien-muted">Role-based access</dd>
                            </div>
                        </div>
                    </dl>
                </div>

                <div class="lg:col-span-6">
                    <div class="relative overflow-hidden rounded-3xl border border-cafien-cream-deep bg-cafien-espresso shadow-cafien-lg">
                        <img
                            src="/images/cafien-interior.jpg"
                            alt="Warm minimalist interior of Cafien specialty coffee shop"
                            class="aspect-[4/3] w-full object-cover object-center lg:aspect-[4/5] lg:max-h-[540px]"
                        />
                        <div
                            class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-cafien-espresso/90 via-cafien-espresso/45 to-transparent p-6 text-cafien-offwhite"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel">
                                Cafien Flagship
                            </p>
                            <p class="mt-1 text-sm text-cafien-cream/90">
                                Calm seating, curated espresso bar, and table reservation &amp; occupancy modules coming in the next release.
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-cafien-cream-deep bg-cafien-offwhite/70 py-6 text-center text-xs text-cafien-muted">
            &copy; {{ new Date().getFullYear() }} Cafien Specialty Coffee House.
        </footer>
    </div>
</template>
