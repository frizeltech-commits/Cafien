<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Armchair,
    CalendarClock,
    CameraOff,
    CheckCircle2,
    Clock,
    ExternalLink,
    User,
    Users,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MetricCard from '@/Components/MetricCard.vue';
import ReservationStatusBadge from '@/Components/ReservationStatusBadge.vue';
import { useGreeting } from '@/composables/useGreeting';
import type { DashboardMetrics, ModuleAvailability, ReservationItem, SharedPageProps } from '@/types';

const props = defineProps<{
    metrics: DashboardMetrics;
    directory: {
        staffAccounts: number;
        customerAccounts: number;
    };
    upcomingReservations: ReservationItem[];
    modules: ModuleAvailability;
}>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const { greeting, formattedDate } = useGreeting();
</script>

<template>
    <Head title="Admin Dashboard" />

    <AdminLayout title="Admin Overview" breadcrumb="Admin Dashboard">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Greeting Banner -->
            <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                    {{ formattedDate }}
                </p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-cafien-espresso">
                    {{ greeting }}, {{ user?.name }}
                </h2>
                <p class="mt-1 text-sm text-cafien-muted">
                    Monitor daily coffee shop operations, floor capacity, and administrative readiness.
                </p>
            </section>

            <!-- Summary Cards -->
            <section aria-label="Operational summary" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <MetricCard
                    label="Total Tables"
                    :value="props.metrics.totalTables"
                    :icon="Armchair"
                    accent="espresso"
                    helper-text="Active operational tables"
                    empty-label="Data belum tersedia"
                />
                <MetricCard
                    label="Available Tables"
                    :value="props.metrics.availableTables"
                    :icon="CheckCircle2"
                    accent="success"
                    empty-label="Data belum tersedia"
                />
                <MetricCard
                    label="Occupied Tables"
                    :value="props.metrics.occupiedTables"
                    :icon="Activity"
                    accent="caramel"
                    empty-label="Data belum tersedia"
                />
                <MetricCard
                    label="Today's Reservations"
                    :value="props.metrics.todayReservations"
                    :icon="CalendarClock"
                    accent="muted"
                    helper-text="Scheduled for today"
                    empty-label="Data belum tersedia"
                />
            </section>

            <!-- Live Account Counts -->
            <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5 shadow-cafien-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-cafien-cream-deep">
                    <div class="flex items-center gap-2.5">
                        <Users class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                        <h3 class="text-sm font-semibold text-cafien-espresso">Active User Directory</h3>
                    </div>
                    <span class="rounded-full bg-cafien-success-soft px-2.5 py-0.5 text-[11px] font-semibold text-cafien-success">
                        Live Database
                    </span>
                </div>
                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-cafien-cream/60 p-4">
                        <dt class="text-xs font-medium text-cafien-muted">Staff Accounts</dt>
                        <dd class="mt-1 text-2xl font-bold text-cafien-espresso">
                            {{ props.directory.staffAccounts }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-cafien-cream/60 p-4">
                        <dt class="text-xs font-medium text-cafien-muted">Customer Accounts</dt>
                        <dd class="mt-1 text-2xl font-bold text-cafien-espresso">
                            {{ props.directory.customerAccounts }}
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- Content Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-cafien-espresso">Occupancy Overview</h3>
                                <p class="text-xs text-cafien-muted">Floor seating status across Cafien zones</p>
                            </div>
                            <span class="rounded-full border border-cafien-cream-deep bg-cafien-cream px-2.5 py-1 text-[11px] font-medium text-cafien-muted">
                                Empty State
                            </span>
                        </div>
                        <div class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-10 text-center">
                            <Armchair class="h-6 w-6 text-cafien-muted" aria-hidden="true" />
                            <p class="mt-3 text-sm font-semibold text-cafien-espresso">Data belum tersedia</p>
                            <p class="mt-1 max-w-md text-xs text-cafien-muted">
                                Connect the Tables and Occupancy Monitoring modules in the next milestone to inspect real-time floor capacity.
                            </p>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-cafien-espresso">Reservation Overview</h3>
                                <p class="text-xs text-cafien-muted">Upcoming table bookings</p>
                            </div>
                            <Link
                                :href="route('manage.reservations.index')"
                                class="text-xs font-semibold text-cafien-caramel-dark hover:underline"
                            >
                                Manage all &rarr;
                            </Link>
                        </div>
                        <ul v-if="props.upcomingReservations.length > 0" class="mt-4 divide-y divide-cafien-cream-deep/70 text-sm">
                            <li
                                v-for="res in props.upcomingReservations"
                                :key="res.id"
                                class="flex flex-wrap items-center justify-between gap-2 py-3"
                            >
                                <div>
                                    <p class="font-semibold text-cafien-espresso">
                                        {{ res.customer?.name ?? 'Guest' }}
                                        <span class="ml-1.5 font-mono text-xs font-normal text-cafien-muted">{{ res.reservation_code }}</span>
                                    </p>
                                    <p class="text-xs text-cafien-muted">
                                        {{ res.reservation_date }} &middot; {{ res.start_time }}–{{ res.end_time }} &middot; {{ res.guest_count }} guests
                                    </p>
                                </div>
                                <ReservationStatusBadge :status="res.status" />
                            </li>
                        </ul>
                        <div v-else class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-10 text-center">
                            <CalendarClock class="h-6 w-6 text-cafien-muted" aria-hidden="true" />
                            <p class="mt-3 text-sm font-semibold text-cafien-espresso">No reservations scheduled</p>
                            <p class="mt-1 max-w-md text-xs text-cafien-muted">
                                Incoming customer reservations will appear here automatically.
                            </p>
                        </div>
                    </section>
                </div>

                <div class="space-y-6 lg:col-span-4">
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <h3 class="text-base font-semibold text-cafien-espresso">Monitoring Status</h3>
                        <div class="mt-4 flex items-center gap-3 rounded-xl border border-cafien-cream-deep bg-cafien-cream/50 p-4">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cafien-espresso/10 text-cafien-espresso">
                                <CameraOff class="h-4 w-4" aria-hidden="true" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-cafien-espresso">Standby</p>
                                <p class="text-xs text-cafien-muted">Video simulation feed not configured</p>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <h3 class="text-base font-semibold text-cafien-espresso">Recent Activity</h3>
                        <div class="mt-4 flex flex-col items-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/35 px-4 py-7 text-center">
                            <Clock class="h-5 w-5 text-cafien-muted" aria-hidden="true" />
                            <p class="mt-2 text-xs font-medium text-cafien-espresso">No recent logs</p>
                            <p class="mt-1 text-xs text-cafien-muted">System events will appear here.</p>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <h3 class="text-base font-semibold text-cafien-espresso">Quick Actions</h3>
                        <div class="mt-4 space-y-2.5">
                            <Link
                                :href="route('profile.edit')"
                                class="flex items-center gap-2.5 rounded-xl border border-cafien-cream-deep px-4 py-3 text-sm font-medium text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/50"
                            >
                                <User class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                                Account Profile
                            </Link>
                            <Link
                                :href="route('home')"
                                class="flex items-center gap-2.5 rounded-xl border border-cafien-cream-deep px-4 py-3 text-sm font-medium text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/50"
                            >
                                <ExternalLink class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                                Public Website
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
