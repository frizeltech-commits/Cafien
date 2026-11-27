<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRight,
    CalendarClock,
    Clock,
    Coffee,
    MapPin,
    Sparkles,
} from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import type {
    GalleryItem,
    OccupancySummary,
    OperatingHourItem,
    PublicProduct,
    SharedPageProps,
    SiteSettings,
} from '@/types';

const props = defineProps<{
    settings: SiteSettings;
    operatingHours: OperatingHourItem[];
    featuredProducts: PublicProduct[];
    galleries: GalleryItem[];
    occupancySummary: OccupancySummary;
    canLogin: boolean;
    canRegister: boolean;
}>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const todayHour = computed(() => props.operatingHours.find((h) => h.is_today) ?? null);
</script>

<template>
    <Head title="Specialty Coffee House" />

    <PublicLayout>
        <!-- Hero Section -->
        <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
            <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="space-y-6 lg:col-span-6">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-cafien-caramel/30 bg-cafien-offwhite px-3.5 py-1.5 text-xs font-semibold text-cafien-roast"
                    >
                        <Coffee class="h-3.5 w-3.5 text-cafien-caramel" aria-hidden="true" />
                        <span>{{ props.settings.shop_name || 'Cafien' }} &middot; Single-Location Specialty Coffee</span>
                    </div>

                    <h1 class="text-4xl font-bold leading-tight tracking-tight text-cafien-espresso sm:text-5xl">
                        {{ props.settings.shop_tagline || 'A better coffee experience starts here.' }}
                    </h1>

                    <p class="max-w-xl text-base leading-relaxed text-cafien-muted sm:text-lg">
                        {{
                            props.settings.shop_description ||
                            'Thoughtfully roasted single-origin beans, calm spaces to gather, and seamless hospitality crafted for our coffee house.'
                        }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <Link
                            :href="route('public.menu.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-6 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            <span>Explore Menu</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                        <Link
                            :href="route('public.about')"
                            class="inline-flex items-center rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-6 py-3.5 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            Our Story
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 gap-4 border-t border-cafien-cream-deep pt-6 sm:grid-cols-2">
                        <div class="flex items-start gap-2.5">
                            <Clock class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel" aria-hidden="true" />
                            <div>
                                <p class="text-xs font-semibold text-cafien-espresso">Today's Hours</p>
                                <p class="text-xs text-cafien-muted">
                                    {{ todayHour ? `${todayHour.day_name}: ${todayHour.formatted}` : 'Lihat jadwal di halaman Contact' }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel" aria-hidden="true" />
                            <div>
                                <p class="text-xs font-semibold text-cafien-espresso">Location</p>
                                <p class="text-xs text-cafien-muted">
                                    {{ props.settings.shop_address || 'Lokasi belum dikonfigurasi' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="relative overflow-hidden rounded-3xl border border-cafien-cream-deep bg-cafien-espresso shadow-cafien-lg">
                        <img
                            src="/images/cafien-interior.jpg"
                            alt="Warm minimalist interior of Cafien specialty coffee house"
                            class="aspect-[4/3] w-full object-cover object-center lg:aspect-[4/5] lg:max-h-[540px]"
                        />
                        <div
                            class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-cafien-espresso/90 via-cafien-espresso/45 to-transparent p-6 text-cafien-offwhite"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel">
                                Warm Space &middot; Curated Roasts
                            </p>
                            <p class="mt-1 text-sm text-cafien-cream/90">
                                Crafted for deep focus, unhurried conversations, and freshly dialed-in espresso.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Live Occupancy Summary Band (Honest Status) -->
        <section class="border-y border-cafien-cream-deep bg-cafien-offwhite">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-6 rounded-2xl border border-cafien-cream-deep bg-cafien-cream/50 p-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1.5">
                        <div class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                            <Activity class="h-4 w-4" aria-hidden="true" />
                            <span>Live Table Occupancy</span>
                        </div>
                        <h2 class="text-xl font-bold text-cafien-espresso">
                            {{ props.occupancySummary.label }}
                        </h2>
                        <p class="max-w-xl text-sm text-cafien-muted">
                            Real-time seating availability powered by privacy-safe table occupancy monitoring will appear here once camera &amp; ROI monitoring is connected.
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-3 sm:gap-4 shrink-0">
                        <div class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-3 text-center">
                            <p class="text-[11px] font-medium text-cafien-muted">Available</p>
                            <p class="mt-1 text-xl font-bold text-cafien-espresso">
                                {{ props.occupancySummary.available_tables ?? '—' }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-3 text-center">
                            <p class="text-[11px] font-medium text-cafien-muted">Occupied</p>
                            <p class="mt-1 text-xl font-bold text-cafien-espresso">
                                {{ props.occupancySummary.occupied_tables ?? '—' }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-3 text-center">
                            <p class="text-[11px] font-medium text-cafien-muted">Status</p>
                            <p class="mt-1 text-xs font-semibold text-cafien-muted uppercase">
                                {{ props.occupancySummary.status }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Popular Menu Section -->
        <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                        Curated Selections
                    </p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-cafien-espresso sm:text-3xl">
                        Popular at Cafien
                    </h2>
                </div>
                <Link
                    :href="route('public.menu.index')"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-cafien-espresso transition hover:text-cafien-caramel-dark"
                >
                    <span>Browse full menu</span>
                    <ArrowRight class="h-4 w-4" aria-hidden="true" />
                </Link>
            </div>

            <div
                v-if="props.featuredProducts.length > 0"
                class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3"
            >
                <ProductCard v-for="product in props.featuredProducts" :key="product.id" :product="product" />
            </div>

            <div
                v-else
                class="mt-8 rounded-2xl border border-dashed border-cafien-cream-deep bg-cafien-offwhite px-6 py-12 text-center"
            >
                <Coffee class="mx-auto h-7 w-7 text-cafien-muted" aria-hidden="true" />
                <p class="mt-3 text-sm font-semibold text-cafien-espresso">Menu populer belum tersedia</p>
                <p class="mt-1 text-xs text-cafien-muted">
                    Pengelola dapat menambahkan kategori dan produk menu dari dashboard admin.
                </p>
            </div>
        </section>

        <!-- About Preview & Gallery -->
        <section class="border-t border-cafien-cream-deep bg-cafien-offwhite">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center">
                    <div class="space-y-4 lg:col-span-5">
                        <div class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                            <Sparkles class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>About Cafien</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-cafien-espresso sm:text-3xl">
                            Designed for calm moments and honest craft
                        </h2>
                        <p class="text-sm leading-relaxed text-cafien-muted">
                            {{
                                props.settings.shop_story ||
                                'Cafien brings together specialty roasting, minimalist architecture, and warm service under one roof.'
                            }}
                        </p>
                        <Link
                            :href="route('public.about')"
                            class="inline-flex items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-cream/60 px-4 py-2.5 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream"
                        >
                            <span>Read our story</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                    </div>

                    <div class="lg:col-span-7">
                        <div
                            v-if="props.galleries.length > 0"
                            class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                        >
                            <figure
                                v-for="item in props.galleries"
                                :key="item.id"
                                class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-cream"
                                :class="props.galleries.length === 1 ? 'sm:col-span-2' : ''"
                            >
                                <img
                                    v-if="item.image_url"
                                    :src="item.image_url"
                                    :alt="item.title"
                                    loading="lazy"
                                    class="aspect-[16/10] w-full object-cover"
                                />
                                <figcaption class="p-4">
                                    <p class="text-sm font-semibold text-cafien-espresso">{{ item.title }}</p>
                                    <p v-if="item.caption" class="mt-0.5 text-xs text-cafien-muted">
                                        {{ item.caption }}
                                    </p>
                                </figcaption>
                            </figure>
                        </div>

                        <div
                            v-else
                            class="rounded-2xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-12 text-center"
                        >
                            <p class="text-sm font-semibold text-cafien-espresso">Gallery belum tersedia</p>
                            <p class="mt-1 text-xs text-cafien-muted">
                                Foto suasana coffee shop akan tampil di sini setelah diunggah oleh admin.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Operating Hours + Reservation CTA -->
        <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Hours Card -->
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm lg:col-span-5">
                    <div class="flex items-center justify-between gap-2 pb-4 border-b border-cafien-cream-deep">
                        <h3 class="text-base font-bold text-cafien-espresso">Operating Hours</h3>
                        <Link
                            :href="route('public.contact')"
                            class="text-xs font-semibold text-cafien-caramel-dark hover:underline"
                        >
                            Contact &amp; Location
                        </Link>
                    </div>

                    <ul v-if="props.operatingHours.length > 0" class="mt-4 divide-y divide-cafien-cream-deep/60 text-sm">
                        <li
                            v-for="hour in props.operatingHours"
                            :key="hour.id"
                            class="flex items-center justify-between py-2"
                            :class="hour.is_today ? 'font-semibold text-cafien-espresso' : 'text-cafien-muted'"
                        >
                            <span class="flex items-center gap-2">
                                <span>{{ hour.day_name }}</span>
                                <span
                                    v-if="hour.is_today"
                                    class="rounded-full bg-cafien-caramel/15 px-2 py-0.5 text-[10px] font-semibold text-cafien-caramel-dark"
                                >
                                    Today
                                </span>
                            </span>
                            <span>{{ hour.formatted }}</span>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-xs text-cafien-muted">
                        Jam operasional belum dikonfigurasi.
                    </p>
                </div>

                <!-- Reservation / Guest Account CTA -->
                <div class="flex flex-col justify-between rounded-2xl bg-cafien-espresso p-7 text-cafien-offwhite shadow-cafien-md lg:col-span-7 sm:p-9">
                    <div class="space-y-3">
                        <div class="inline-flex items-center gap-2 rounded-full border border-cafien-offwhite/20 bg-cafien-offwhite/10 px-3 py-1 text-xs font-semibold text-cafien-cream">
                            <CalendarClock class="h-3.5 w-3.5 text-cafien-caramel" aria-hidden="true" />
                            <span>Table Reservation</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">
                            Reserve your table at Cafien
                        </h2>
                        <p class="max-w-xl text-sm leading-relaxed text-cafien-cream/80">
                            Check real-time table availability against our operating schedule and book your preferred seating ahead of your visit.
                        </p>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <Link
                            :href="route('public.reservation.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-caramel px-5 py-3 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-caramel-dark"
                        >
                            <span>Reserve a Table</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                        <Link
                            v-if="user"
                            :href="route(user.dashboard_route)"
                            class="inline-flex items-center rounded-xl border border-cafien-offwhite/25 px-5 py-3 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-offwhite/10"
                        >
                            Open My Account
                        </Link>
                        <Link
                            v-else-if="canLogin"
                            :href="route('login')"
                            class="inline-flex items-center rounded-xl border border-cafien-offwhite/25 px-5 py-3 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-offwhite/10"
                        >
                            Sign in
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
