<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { CalendarClock, Clock, Coffee, MapPin } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import TableFloorSketch from '@/Components/TableFloorSketch.vue';
import { formatRupiah } from '@/utils/format';
import type {
    GalleryItem,
    OccupancySummary,
    OperatingHourItem,
    PublicOccupancyPayload,
    PublicProduct,
    SiteSettings,
} from '@/types';

const props = defineProps<{
    settings: SiteSettings;
    operatingHours: OperatingHourItem[];
    featuredProducts: PublicProduct[];
    galleries: GalleryItem[];
    occupancySummary: OccupancySummary;
    initialOccupancy: PublicOccupancyPayload;
    canLogin: boolean;
    canRegister: boolean;
}>();

const leadProduct = computed(() => props.featuredProducts[0] ?? null);
const secondaryProducts = computed(() => props.featuredProducts.slice(1, 5));
const todayHour = computed(() => props.operatingHours.find((h) => h.is_today) ?? null);
</script>

<template>
    <Head title="Live Meja & Specialty Coffee" />

    <PublicLayout>
        <!-- Section 1 (Primary Above-the-Fold Focal Point): Live Architectural Floor Plan -->
        <section class="mx-auto max-w-6xl px-4 pb-12 pt-8 sm:px-6 sm:pb-16 sm:pt-10 lg:px-8">
            <TableFloorSketch :initial-occupancy="props.initialOccupancy" compact-heading />
        </section>

        <!-- Section 2 (Asymmetric Editorial Rhythm): Curated Menu Selections -->
        <section class="border-y border-cafien-cream-deep bg-cafien-offwhite">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
                <div
                    v-reveal
                    class="flex flex-col items-start justify-between gap-4 border-b border-cafien-cream-deep pb-6 sm:flex-row sm:items-end"
                >
                    <div>
                        <p class="text-xs font-semibold text-cafien-caramel-dark">
                            Dari Barista Cafien
                        </p>
                        <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-cafien-espresso">
                            Sajian Pilihan Hari Ini
                        </h2>
                    </div>
                    <Link
                        :href="route('public.menu.index')"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-cafien-cream-deep bg-cafien-cream/60 px-4 py-2 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    >
                        Lihat Semua Menu
                    </Link>
                </div>

                <div v-if="leadProduct" class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <!-- Lead Editorial Feature (5 Cols) -->
                    <article
                        v-reveal="60"
                        class="group flex flex-col overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-cream/45 transition-all duration-200 hover:border-brand-300 hover:shadow-soft lg:col-span-5"
                    >
                        <Link
                            :href="route('public.menu.show', leadProduct.slug)"
                            class="relative block aspect-[4/3] overflow-hidden bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-cafien-caramel"
                        >
                            <img
                                v-if="leadProduct.image_url"
                                :src="leadProduct.image_url"
                                :alt="leadProduct.name"
                                width="640"
                                height="480"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]"
                            />
                            <div
                                v-else
                                class="flex h-full w-full flex-col items-center justify-center bg-cafien-cream-deep/65 text-cafien-roast/60"
                            >
                                <Coffee class="h-10 w-10 stroke-[1.5]" aria-hidden="true" />
                                <span class="mt-2 text-xs font-semibold">Signature Brew</span>
                            </div>
                        </Link>
                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-cafien-caramel-dark">
                                    {{ leadProduct.category?.name || 'Menu Utama' }}
                                </span>
                                <span class="font-bold text-cafien-espresso">
                                    {{ formatRupiah(leadProduct.price) }}
                                </span>
                            </div>
                            <h3 class="mt-2 font-display text-2xl font-semibold text-cafien-espresso">
                                <Link
                                    :href="route('public.menu.show', leadProduct.slug)"
                                    class="hover:text-cafien-roast focus:outline-none focus-visible:underline"
                                >
                                    {{ leadProduct.name }}
                                </Link>
                            </h3>
                            <p v-if="leadProduct.description" class="mt-2 text-sm leading-relaxed text-cafien-muted">
                                {{ leadProduct.description }}
                            </p>
                            <div class="mt-auto pt-5">
                                <Link
                                    :href="route('public.menu.show', leadProduct.slug)"
                                    class="inline-flex min-h-[44px] items-center rounded-xl bg-cafien-espresso px-4 py-2 text-xs font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                >
                                    Detail Sajian
                                </Link>
                            </div>
                        </div>
                    </article>

                    <!-- Compact Editorial Menu List (7 Cols) -->
                    <div
                        v-reveal="140"
                        class="divide-y divide-cafien-cream-deep rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite lg:col-span-7"
                    >
                        <article
                            v-for="product in secondaryProducts"
                            :key="product.id"
                            class="group flex flex-col justify-between gap-4 p-5 transition hover:bg-cafien-cream/35 sm:flex-row sm:items-center"
                        >
                            <div class="flex min-w-0 items-center gap-4">
                                <Link
                                    :href="route('public.menu.show', product.slug)"
                                    class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-cafien-cream-deep bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                                >
                                    <img
                                        v-if="product.image_url"
                                        :src="product.image_url"
                                        :alt="product.name"
                                        width="64"
                                        height="64"
                                        loading="lazy"
                                        class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                    />
                                    <div v-else class="flex h-full w-full items-center justify-center text-cafien-roast/50">
                                        <Coffee class="h-5 w-5" aria-hidden="true" />
                                    </div>
                                </Link>
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-bold text-cafien-espresso">
                                            <Link
                                                :href="route('public.menu.show', product.slug)"
                                                class="hover:text-cafien-caramel-dark focus:outline-none focus-visible:underline"
                                            >
                                                {{ product.name }}
                                            </Link>
                                        </h3>
                                        <span
                                            v-if="product.availability_status === 'sold_out'"
                                            class="rounded-md bg-cafien-espresso px-2 py-0.5 text-[11px] font-semibold text-cafien-offwhite"
                                        >
                                            Habis
                                        </span>
                                    </div>
                                    <p v-if="product.description" class="line-clamp-2 text-xs leading-relaxed text-cafien-muted">
                                        {{ product.description }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center justify-between gap-4 sm:flex-col sm:items-end sm:gap-1">
                                <span class="text-sm font-bold text-cafien-espresso">
                                    {{ formatRupiah(product.price) }}
                                </span>
                                <span v-if="product.category" class="text-[11px] font-medium text-cafien-muted">
                                    {{ product.category.name }}
                                </span>
                            </div>
                        </article>
                    </div>
                </div>

                <div
                    v-else
                    class="mt-8 rounded-2xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-12 text-center"
                >
                    <Coffee class="mx-auto h-7 w-7 text-cafien-muted" aria-hidden="true" />
                    <p class="mt-3 text-sm font-semibold text-cafien-espresso">Menu pilihan belum tersedia</p>
                    <p class="mt-1 text-xs text-cafien-muted">
                        Pengelola dapat menambahkan kategori dan produk menu dari dashboard admin.
                    </p>
                </div>
            </div>
        </section>

        <!-- Section 3 (Deep Espresso Hospitality Band): Interior Atmosphere, Hours & Reservation -->
        <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
                <!-- Interior Photo + Story (7 Cols) -->
                <div v-reveal class="space-y-6 lg:col-span-7">
                    <figure class="group overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-espresso">
                        <img
                            src="/images/cafien-interior.jpg"
                            alt="Interior ruang duduk kayu hangat di coffee shop Cafien"
                            width="1200"
                            height="800"
                            loading="lazy"
                            class="aspect-[3/2] w-full object-cover object-center transition-transform duration-700 ease-out group-hover:scale-[1.03]"
                        />
                    </figure>

                    <div class="space-y-3">
                        <h2 class="font-display text-2xl font-semibold tracking-tight text-cafien-espresso sm:text-3xl">
                            {{ props.settings.shop_tagline || 'Ruang tenang untuk kopi seduh tangan dan percakapan.' }}
                        </h2>
                        <p class="text-sm leading-relaxed text-cafien-muted">
                            {{
                                props.settings.shop_story ||
                                props.settings.shop_description ||
                                'Cafien menghadirkan kopi specialty sangrai segar dalam ruang minimalis satu lokasi.'
                            }}
                        </p>
                        <div class="flex flex-wrap items-center gap-3 pt-2">
                            <Link
                                :href="route('public.reservation.index')"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-caramel px-5 py-2.5 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-caramel-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-espresso"
                            >
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                <span>Pesan Meja untuk Nanti</span>
                            </Link>
                            <Link
                                :href="route('public.about')"
                                class="inline-flex min-h-[44px] items-center rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-5 py-2.5 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            >
                                Cerita Cafien
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Operating Hours & Location Ledger (5 Cols) -->
                <aside v-reveal="120" class="space-y-5 lg:col-span-5">
                    <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6">
                        <div class="flex items-center justify-between border-b border-cafien-cream-deep pb-3.5">
                            <div class="flex items-center gap-2">
                                <Clock class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                                <h3 class="text-base font-bold text-cafien-espresso">Jam Operasional</h3>
                            </div>
                            <span v-if="todayHour" class="text-xs font-semibold text-cafien-caramel-dark">
                                Hari ini: {{ todayHour.formatted }}
                            </span>
                        </div>

                        <ul v-if="props.operatingHours.length > 0" class="mt-3 divide-y divide-cafien-cream-deep/65 text-sm">
                            <li
                                v-for="hour in props.operatingHours"
                                :key="hour.id"
                                class="flex items-center justify-between py-2.5"
                                :class="hour.is_today ? 'font-bold text-cafien-espresso' : 'text-cafien-muted'"
                            >
                                <span>{{ hour.day_name }}</span>
                                <span>{{ hour.formatted }}</span>
                            </li>
                        </ul>
                        <p v-else class="mt-4 text-xs text-cafien-muted">
                            Jam operasional belum dikonfigurasi oleh pengelola.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6">
                        <div class="flex items-start gap-2.5">
                            <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel-dark" aria-hidden="true" />
                            <div class="space-y-1.5">
                                <h3 class="text-sm font-bold text-cafien-espresso">Lokasi &amp; Kontak</h3>
                                <p class="text-xs leading-relaxed text-cafien-muted">
                                    {{ props.settings.shop_address || 'Alamat coffee shop belum diisi oleh pengelola di halaman Settings.' }}
                                </p>
                                <Link
                                    :href="route('public.contact')"
                                    class="inline-block pt-1 text-xs font-semibold text-cafien-espresso underline underline-offset-4 hover:text-cafien-caramel-dark"
                                >
                                    Lihat halaman kontak &amp; peta
                                </Link>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
