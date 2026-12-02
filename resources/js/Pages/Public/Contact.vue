<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Clock, Globe, Instagram, Mail, MapPin, Phone } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import type { OperatingHourItem, SiteSettings } from '@/types';

const props = defineProps<{
    settings: SiteSettings;
    operatingHours: OperatingHourItem[];
}>();
</script>

<template>
    <Head title="Contact &amp; Location" />

    <PublicLayout>
        <section class="border-b border-cafien-cream-deep bg-cafien-offwhite">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                    Visit Cafien
                </p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-cafien-espresso sm:text-4xl">
                    Contact &amp; Operating Hours
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-cafien-muted">
                    Find our daily hours, location details, and official channels for our single-location coffee shop.
                </p>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Contact Information -->
                <div v-reveal class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 lg:col-span-6 sm:p-8">
                    <h2 class="text-lg font-bold text-cafien-espresso">Location &amp; Channels</h2>
                    <p class="mt-1 text-xs text-cafien-muted">
                        Informasi dikelola langsung melalui pengaturan coffee shop.
                    </p>

                    <dl class="mt-6 space-y-5 text-sm">
                        <div class="flex items-start gap-3.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-cafien-cream text-cafien-caramel-dark">
                                <MapPin class="h-4 w-4" aria-hidden="true" />
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Address</dt>
                                <dd class="mt-1 text-cafien-ink">
                                    {{ props.settings.shop_address || 'Alamat belum dikonfigurasi oleh pengelola.' }}
                                </dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-cafien-cream text-cafien-caramel-dark">
                                <Phone class="h-4 w-4" aria-hidden="true" />
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Phone</dt>
                                <dd class="mt-1 text-cafien-ink">
                                    {{ props.settings.shop_phone || 'Nomor kontak belum dikonfigurasi.' }}
                                </dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-cafien-cream text-cafien-caramel-dark">
                                <Mail class="h-4 w-4" aria-hidden="true" />
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Email</dt>
                                <dd class="mt-1 text-cafien-ink">
                                    {{ props.settings.shop_email || 'Email bisnis belum dikonfigurasi.' }}
                                </dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-cafien-cream text-cafien-caramel-dark">
                                <Instagram class="h-4 w-4" aria-hidden="true" />
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Instagram</dt>
                                <dd class="mt-1 text-cafien-ink">
                                    {{ props.settings.shop_instagram || 'Media sosial belum dikonfigurasi.' }}
                                </dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-cafien-cream text-cafien-caramel-dark">
                                <Globe class="h-4 w-4" aria-hidden="true" />
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Timezone</dt>
                                <dd class="mt-1 text-cafien-ink">
                                    {{ props.settings.shop_timezone || 'Asia/Jakarta' }}
                                </dd>
                            </div>
                        </div>
                    </dl>
                </div>

                <!-- Operating Hours -->
                <div v-reveal="100" class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 lg:col-span-6 sm:p-8">
                    <div class="flex items-center gap-2.5">
                        <Clock class="h-5 w-5 text-cafien-caramel-dark" aria-hidden="true" />
                        <h2 class="text-lg font-bold text-cafien-espresso">Operating Hours</h2>
                    </div>

                    <ul v-if="props.operatingHours.length > 0" class="mt-6 divide-y divide-cafien-cream-deep/70 text-sm">
                        <li
                            v-for="hour in props.operatingHours"
                            :key="hour.id"
                            class="flex items-center justify-between py-3"
                            :class="hour.is_today ? 'font-semibold text-cafien-espresso' : 'text-cafien-muted'"
                        >
                            <span class="flex items-center gap-2">
                                <span>{{ hour.day_name }}</span>
                                <span
                                    v-if="hour.is_today"
                                    class="rounded-full bg-cafien-caramel/15 px-2.5 py-0.5 text-[10px] font-semibold text-cafien-caramel-dark"
                                >
                                    Today
                                </span>
                            </span>
                            <span :class="hour.is_closed ? 'text-cafien-danger font-medium' : ''">
                                {{ hour.formatted }}
                            </span>
                        </li>
                    </ul>

                    <p v-else class="mt-6 text-sm text-cafien-muted">
                        Jadwal jam operasional belum dikonfigurasi.
                    </p>
                </div>
            </div>

            <!-- Conditional Map Embed (Only rendered when configured in database settings) -->
            <div
                v-if="props.settings.shop_map_embed_url"
                v-reveal="120"
                class="mt-8 overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite"
            >
                <iframe
                    :src="props.settings.shop_map_embed_url"
                    title="Cafien Coffee Shop Map"
                    class="h-80 w-full border-0"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                />
            </div>
        </section>
    </PublicLayout>
</template>
