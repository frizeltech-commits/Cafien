<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Clock, Coffee, HeartHandshake, MapPin, Sun } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import type { GalleryItem, OperatingHourItem, SiteSettings } from '@/types';

const props = defineProps<{
    settings: SiteSettings;
    operatingHours: OperatingHourItem[];
    galleries: GalleryItem[];
}>();

const values = [
    {
        icon: Coffee,
        title: 'Small-Batch Specialty Roasts',
        description:
            'We source traceable Indonesian and seasonal single-origin lots, dialed in daily for clarity and balanced sweetness.',
    },
    {
        icon: Sun,
        title: 'Calm, Intentional Space',
        description:
            'Botanical greenery, natural morning light, and thoughtful acoustic comfort designed for focus and conversation.',
    },
    {
        icon: HeartHandshake,
        title: 'Transparent Hospitality',
        description:
            'Built around honest craft and privacy-conscious space technology so every guest feels welcome from arrival to last sip.',
    },
];
</script>

<template>
    <Head title="About" />

    <PublicLayout>
        <!-- Hero -->
        <section class="border-b border-cafien-cream-deep bg-cafien-offwhite">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="max-w-3xl space-y-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                        Our Story
                    </p>
                    <h1 class="text-3xl font-bold tracking-tight text-cafien-espresso sm:text-5xl">
                        Crafted for a calmer specialty coffee experience.
                    </h1>
                    <p class="text-base leading-relaxed text-cafien-muted sm:text-lg">
                        {{
                            props.settings.shop_story ||
                            'Cafien is a single-location specialty coffee house dedicated to small-batch roasting, mindful brewing, and warm hospitality.'
                        }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Values -->
        <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <article
                    v-for="(item, idx) in values"
                    :key="item.title"
                    v-reveal="idx * 90"
                    class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 transition-colors duration-200 hover:border-brand-300"
                >
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-cafien-espresso text-cafien-offwhite">
                        <component :is="item.icon" class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <h2 class="mt-4 text-lg font-bold text-cafien-espresso">{{ item.title }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-cafien-muted">{{ item.description }}</p>
                </article>
            </div>
        </section>

        <!-- Interior Showcase -->
        <section class="border-y border-cafien-cream-deep bg-cafien-offwhite">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-end">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                            Inside Cafien
                        </p>
                        <h2 class="mt-1 text-2xl font-bold text-cafien-espresso">Space &amp; Atmosphere</h2>
                    </div>
                    <Link
                        :href="route('public.menu.index')"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-cafien-espresso hover:text-cafien-caramel-dark"
                    >
                        <span>Explore our menu</span>
                        <ArrowRight class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>

                <div v-if="props.galleries.length > 0" class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <figure
                        v-for="(photo, idx) in props.galleries"
                        :key="photo.id"
                        v-reveal="idx * 70"
                        class="group overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-cream"
                        :class="props.galleries.length === 1 ? 'sm:col-span-2 lg:col-span-3' : ''"
                    >
                        <img
                            v-if="photo.image_url"
                            :src="photo.image_url"
                            :alt="photo.title"
                            width="800"
                            height="600"
                            loading="lazy"
                            class="w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.03]"
                            :class="props.galleries.length === 1 ? 'aspect-[21/9] max-h-[420px]' : 'aspect-[4/3]'"
                        />
                        <figcaption class="p-4">
                            <p class="text-sm font-semibold text-cafien-espresso">{{ photo.title }}</p>
                            <p v-if="photo.caption" class="mt-1 text-xs text-cafien-muted">{{ photo.caption }}</p>
                        </figcaption>
                    </figure>
                </div>

                <div
                    v-else
                    v-reveal
                    class="group mt-8 overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-cream"
                >
                    <img
                        src="/images/cafien-interior.jpg"
                        alt="Cafien specialty coffee house interior"
                        width="1200"
                        height="514"
                        loading="lazy"
                        class="aspect-[21/9] max-h-[420px] w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.02]"
                    />
                </div>
            </div>
        </section>

        <!-- Hours & Location Summary -->
        <section v-reveal class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                    <div class="flex items-center gap-2.5 text-cafien-espresso">
                        <Clock class="h-5 w-5 text-cafien-caramel-dark" aria-hidden="true" />
                        <h3 class="text-base font-bold">Operating Hours</h3>
                    </div>
                    <ul v-if="props.operatingHours.length > 0" class="mt-4 divide-y divide-cafien-cream-deep/60 text-sm">
                        <li
                            v-for="hour in props.operatingHours"
                            :key="hour.id"
                            class="flex items-center justify-between py-2"
                            :class="hour.is_today ? 'font-semibold text-cafien-espresso' : 'text-cafien-muted'"
                        >
                            <span>{{ hour.day_name }}</span>
                            <span>{{ hour.formatted }}</span>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-xs text-cafien-muted">
                        Jam operasional belum diatur.
                    </p>
                </div>

                <div class="flex flex-col justify-between rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                    <div>
                        <div class="flex items-center gap-2.5 text-cafien-espresso">
                            <MapPin class="h-5 w-5 text-cafien-caramel-dark" aria-hidden="true" />
                            <h3 class="text-base font-bold">Location &amp; Contact</h3>
                        </div>
                        <p class="mt-4 text-sm leading-relaxed text-cafien-muted">
                            {{
                                props.settings.shop_address ||
                                'Alamat coffee shop belum dikonfigurasi oleh pengelola. Silakan cek halaman Contact untuk informasi terbaru.'
                            }}
                        </p>
                    </div>

                    <div class="mt-6">
                        <Link
                            :href="route('public.contact')"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-3 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast"
                        >
                            <span>Contact &amp; Location Details</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
