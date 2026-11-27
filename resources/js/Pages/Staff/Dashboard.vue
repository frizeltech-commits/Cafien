<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Armchair,
    CalendarClock,
    CheckCircle2,
    Coffee,
    ExternalLink,
    User,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MetricCard from '@/Components/MetricCard.vue';
import ReservationStatusBadge from '@/Components/ReservationStatusBadge.vue';
import { useGreeting } from '@/composables/useGreeting';
import type { ModuleAvailability, ReservationItem, SharedPageProps } from '@/types';

const props = defineProps<{
    operations: {
        todayReservations: number | null;
        upcomingReservations: ReservationItem[];
        availableTables: number | null;
        occupiedTables: number | null;
    };
    modules: ModuleAvailability;
}>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const { greeting, formattedDate } = useGreeting();
</script>

<template>
    <Head title="Staff Dashboard" />

    <AdminLayout title="Staff Operations" breadcrumb="Staff Dashboard">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Greeting -->
            <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                    {{ formattedDate }}
                </p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-cafien-espresso">
                    {{ greeting }}, {{ user?.name }}
                </h2>
                <p class="mt-1 text-sm text-cafien-muted">
                    Floor operations workspace for today's reservations and seating availability at Cafien.
                </p>
            </section>

            <!-- Operational Summary Cards -->
            <section aria-label="Floor operations summary" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <MetricCard
                    label="Today's Reservations"
                    :value="props.operations.todayReservations"
                    :icon="CalendarClock"
                    accent="espresso"
                    helper-text="Active bookings today"
                    empty-label="Data belum tersedia"
                />
                <MetricCard
                    label="Available Tables"
                    :value="props.operations.availableTables"
                    :icon="CheckCircle2"
                    accent="success"
                    empty-label="Data belum tersedia"
                />
                <MetricCard
                    label="Occupied Tables"
                    :value="props.operations.occupiedTables"
                    :icon="Activity"
                    accent="caramel"
                    empty-label="Data belum tersedia"
                />
            </section>

            <!-- Floor Panels -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Upcoming Reservations -->
                <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm lg:col-span-7">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-cafien-espresso">Upcoming Reservations</h3>
                            <p class="text-xs text-cafien-muted">Pending &amp; confirmed guest arrivals for your shift</p>
                        </div>
                        <Link
                            :href="route('manage.reservations.index')"
                            class="text-xs font-semibold text-cafien-caramel-dark hover:underline"
                        >
                            Open queue &rarr;
                        </Link>
                    </div>

                    <ul v-if="props.operations.upcomingReservations.length > 0" class="mt-4 divide-y divide-cafien-cream-deep/70 text-sm">
                        <li
                            v-for="res in props.operations.upcomingReservations"
                            :key="res.id"
                            class="flex flex-wrap items-center justify-between gap-2 py-3"
                        >
                            <div>
                                <p class="font-semibold text-cafien-espresso">
                                    {{ res.customer?.name ?? 'Guest' }}
                                    <span class="ml-1.5 font-mono text-xs font-normal text-cafien-muted">{{ res.reservation_code }}</span>
                                </p>
                                <p class="text-xs text-cafien-muted">
                                    {{ res.reservation_date }} &middot; {{ res.start_time }}–{{ res.end_time }} &middot;
                                    {{ res.tables.map((t) => t.table_number).join(', ') }} ({{ res.guest_count }} guests)
                                </p>
                            </div>
                            <ReservationStatusBadge :status="res.status" />
                        </li>
                    </ul>

                    <div v-else class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-10 text-center">
                        <CalendarClock class="h-6 w-6 text-cafien-muted" aria-hidden="true" />
                        <p class="mt-3 text-sm font-semibold text-cafien-espresso">No upcoming reservations</p>
                        <p class="mt-1 max-w-sm text-xs text-cafien-muted">
                            Confirmed and pending guest bookings will appear here automatically.
                        </p>
                    </div>
                </section>

                <!-- Table Status & Operational Actions -->
                <div class="space-y-6 lg:col-span-5">
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <h3 class="text-base font-semibold text-cafien-espresso">Table Status</h3>
                        <div class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-5 py-8 text-center">
                            <Armchair class="h-6 w-6 text-cafien-muted" aria-hidden="true" />
                            <p class="mt-2.5 text-sm font-semibold text-cafien-espresso">Floor map pending</p>
                            <p class="mt-1 text-xs text-cafien-muted">
                                Live table status will display here once the Tables module is available.
                            </p>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <h3 class="text-base font-semibold text-cafien-espresso">Quick Links</h3>
                        <div class="mt-4 space-y-2.5">
                            <Link
                                :href="route('profile.edit')"
                                class="flex items-center gap-2.5 rounded-xl border border-cafien-cream-deep px-4 py-3 text-sm font-medium text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/50"
                            >
                                <User class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                                My Staff Profile
                            </Link>
                            <Link
                                :href="route('home')"
                                class="flex items-center gap-2.5 rounded-xl border border-cafien-cream-deep px-4 py-3 text-sm font-medium text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/50"
                            >
                                <ExternalLink class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                                Cafien Public Page
                            </Link>
                            <div
                                aria-disabled="true"
                                class="flex cursor-not-allowed items-center justify-between rounded-xl border border-cafien-cream-deep/70 bg-cafien-cream/40 px-4 py-3 text-sm text-cafien-muted"
                            >
                                <span class="flex items-center gap-2.5">
                                    <Coffee class="h-4 w-4" aria-hidden="true" />
                                    Check-in Guest
                                </span>
                                <span class="rounded-full bg-cafien-cream-deep px-2 py-0.5 text-[10px] font-semibold">
                                    Coming soon
                                </span>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
