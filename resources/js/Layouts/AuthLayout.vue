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
        headline: 'Pengalaman ngopi yang tenang, dimulai dari kursi yang tepat.',
        description:
            'Biji kopi specialty sangrai segar, suasana ruang nyaman, dan pantauan ketersediaan meja secara langsung untuk satu lokasi Cafien.',
    }
);
</script>

<template>
    <div class="min-h-screen w-full overflow-x-hidden bg-[#FAFFFB] lg:grid lg:grid-cols-12">
        <!-- Left Brand Panel (Desktop) -->
        <aside
            class="relative hidden overflow-hidden bg-brand-900 p-10 lg:col-span-6 lg:flex lg:flex-col lg:justify-between xl:col-span-7 xl:p-14"
        >
            <img
                src="/images/cafien-interior.jpg"
                alt=""
                width="1200"
                height="800"
                aria-hidden="true"
                class="absolute inset-0 h-full w-full object-cover object-center opacity-45"
            />
            <div
                class="absolute inset-0 bg-gradient-to-t from-brand-900 via-brand-900/80 to-brand-900/60"
                aria-hidden="true"
            />

            <div class="relative z-10 flex items-center justify-between">
                <Link
                    :href="route('home')"
                    class="inline-flex rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                >
                    <BrandLogo variant="light" subtitle="Specialty Coffee House" />
                </Link>
            </div>

            <div class="relative z-10 max-w-lg space-y-4">
                <h1 class="font-display text-4xl font-semibold leading-tight tracking-tight text-white xl:text-5xl">
                    {{ headline }}
                </h1>

                <p class="text-base leading-relaxed text-brand-100/90">
                    {{ description }}
                </p>
            </div>

            <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-6 text-xs text-brand-100/75">
                <span>Cafien Specialty Coffee</span>
                <span>Single Location · Live Table View</span>
            </div>
        </aside>

        <!-- Right Form Column (Mobile + Desktop) -->
        <div class="flex min-h-screen flex-col bg-white lg:col-span-6 xl:col-span-5">
            <!-- Compact Mobile Brand Header -->
            <header class="relative overflow-hidden bg-brand-900 px-6 py-6 text-white lg:hidden">
                <img
                    src="/images/cafien-interior.jpg"
                    alt=""
                    width="800"
                    height="400"
                    aria-hidden="true"
                    class="absolute inset-0 h-full w-full object-cover object-center opacity-25"
                />
                <div class="absolute inset-0 bg-brand-900/80" aria-hidden="true" />
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <Link
                        :href="route('home')"
                        class="inline-flex rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                    >
                        <BrandLogo variant="light" subtitle="Specialty Coffee" />
                    </Link>
                    <Link
                        :href="route('home')"
                        class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-white/20 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                        Beranda
                    </Link>
                </div>
                <p class="relative z-10 mt-3 text-xs leading-relaxed text-brand-100/90">
                    {{ headline }}
                </p>
            </header>

            <!-- Desktop Top Bar -->
            <div class="hidden items-center justify-end px-8 pt-7 lg:flex xl:px-12">
                <Link
                    :href="route('home')"
                    class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                >
                    <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                    Kembali ke Cafien
                </Link>
            </div>

            <!-- Main Form Slot -->
            <main class="flex flex-1 items-center justify-center px-6 py-10 sm:px-10 lg:px-12">
                <div class="w-full max-w-md">
                    <slot />
                </div>
            </main>

            <footer class="px-6 py-5 text-center text-xs text-slate-500 lg:px-12">
                &copy; {{ new Date().getFullYear() }} Cafien. All rights reserved.
            </footer>
        </div>
    </div>
</template>
