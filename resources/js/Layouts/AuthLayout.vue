<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import BrandLogo from '@/Components/BrandLogo.vue';

withDefaults(
    defineProps<{
        headline?: string;
        description?: string;
    }>(),
    {
        headline: 'A better coffee experience starts here.',
        description:
            'Thoughtfully roasted single-origin beans, calm spaces to gather, and seamless hospitality crafted for our single-location coffee house.',
    }
);
</script>

<template>
    <div class="min-h-screen w-full overflow-x-hidden bg-cafien-cream lg:grid lg:grid-cols-12">
        <!-- Left Brand Panel (Desktop) -->
        <aside
            class="relative hidden lg:col-span-6 lg:flex lg:flex-col lg:justify-between xl:col-span-7 overflow-hidden bg-cafien-espresso p-10 xl:p-14"
        >
            <img
                src="/images/cafien-interior.jpg"
                alt=""
                aria-hidden="true"
                class="absolute inset-0 h-full w-full object-cover object-center opacity-70"
            />
            <div
                class="absolute inset-0 bg-gradient-to-t from-cafien-espresso via-cafien-espresso/75 to-cafien-espresso/55"
                aria-hidden="true"
            />

            <div class="relative z-10 flex items-center justify-between">
                <Link
                    :href="route('home')"
                    class="inline-flex rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                >
                    <BrandLogo variant="light" subtitle="Specialty Coffee House" />
                </Link>
            </div>

            <div class="relative z-10 max-w-lg space-y-5">
                <div
                    class="inline-flex items-center gap-2 rounded-full border border-cafien-offwhite/20 bg-cafien-espresso/60 px-3.5 py-1.5 text-xs font-medium text-cafien-cream backdrop-blur-sm"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-cafien-caramel" aria-hidden="true" />
                    Single-Origin Craft &amp; Warm Hospitality
                </div>

                <h1 class="text-4xl font-bold leading-tight tracking-tight text-cafien-offwhite xl:text-5xl">
                    {{ headline }}
                </h1>

                <p class="text-base leading-relaxed text-cafien-cream/85">
                    {{ description }}
                </p>
            </div>

            <div class="relative z-10 flex items-center justify-between border-t border-cafien-offwhite/15 pt-6 text-xs text-cafien-cream/70">
                <span>Cafien Specialty Coffee</span>
                <span>Open Daily &middot; Single Location</span>
            </div>
        </aside>

        <!-- Right Form Column (Mobile + Desktop) -->
        <div class="flex min-h-screen flex-col bg-cafien-offwhite lg:col-span-6 xl:col-span-5">
            <!-- Compact Mobile Brand Header -->
            <header class="relative overflow-hidden bg-cafien-espresso px-6 py-6 text-cafien-offwhite lg:hidden">
                <img
                    src="/images/cafien-interior.jpg"
                    alt=""
                    aria-hidden="true"
                    class="absolute inset-0 h-full w-full object-cover object-center opacity-35"
                />
                <div class="absolute inset-0 bg-cafien-espresso/80" aria-hidden="true" />
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <Link
                        :href="route('home')"
                        class="inline-flex rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    >
                        <BrandLogo variant="light" subtitle="Specialty Coffee" />
                    </Link>
                    <Link
                        :href="route('home')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-cafien-offwhite/20 px-3 py-1.5 text-xs font-medium text-cafien-cream transition hover:bg-cafien-offwhite/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                        Home
                    </Link>
                </div>
                <p class="relative z-10 mt-3 text-xs leading-relaxed text-cafien-cream/85">
                    {{ headline }}
                </p>
            </header>

            <!-- Desktop Top Bar -->
            <div class="hidden items-center justify-end px-8 pt-7 lg:flex xl:px-12">
                <Link
                    :href="route('home')"
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-cafien-muted transition hover:bg-cafien-cream hover:text-cafien-espresso focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                >
                    <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                    Back to Cafien
                </Link>
            </div>

            <!-- Main Form Slot -->
            <main class="flex flex-1 items-center justify-center px-6 py-10 sm:px-10 lg:px-12">
                <div class="w-full max-w-md">
                    <slot />
                </div>
            </main>

            <footer class="px-6 py-5 text-center text-xs text-cafien-muted lg:px-12">
                &copy; {{ new Date().getFullYear() }} Cafien. All rights reserved.
            </footer>
        </div>
    </div>
</template>
