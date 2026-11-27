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
    Shield,
    User,
    Users,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MetricCard from '@/Components/MetricCard.vue';
import ReservationStatusBadge from '@/Components/ReservationStatusBadge.vue';
import { useGreeting } from '@/composables/useGreeting';
import type {
    DashboardMetrics,
    ModuleAvailability,
    OccupancySummary,
    ReservationItem,
    SharedPageProps,
} from '@/types';

interface OwnerActivityItem {
    id: number;
    action: string;
    description: string;
    actor_name: string;
    created_at: string | null;
}

const props = defineProps<{
    metrics: DashboardMetrics;
    directory: {
        internalAccounts: number;
        customerAccounts: number;
        totalAccounts: number;
    };
    upcomingReservations: ReservationItem[];
    occupancySummary?: OccupancySummary;
    recentActivities?: OwnerActivityItem[];
    modules: ModuleAvailability;
}>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const { greeting, formattedDate } = useGreeting();
</script>

<template>
    <Head title="Owner Dashboard" />

    <AdminLayout title="Owner Overview" breadcrumb="Owner Dashboard">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Greeting Banner -->
            <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                            {{ formattedDate }}
                        </p>
                        <h2 class="text-2xl font-bold tracking-tight text-cafien-espresso">
                            {{ greeting }}, {{ user?.name }}
                        </h2>
                        <p class="text-sm text-cafien-muted">
                            Executive overview of Cafien operations, seating availability, and registered accounts.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-cream/70 px-3.5 py-2 text-xs font-medium text-cafien-roast"
                        >
                            <Shield class="h-3.5 w-3.5 text-cafien-caramel-dark" aria-hidden="true" />
                            Owner Access Level
                        </span>
                    </div>
                </div>
            </section>

            <!-- Primary Operational Summary Cards -->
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

            <!-- Live Database Account Directory Summary -->
            <section
                aria-label="Account directory summary"
                class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5 shadow-cafien-sm"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-cafien-cream-deep">
                    <div class="flex items-center gap-2.5">
                        <Users class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                        <h3 class="text-sm font-semibold text-cafien-espresso">Registered Accounts</h3>
                    </div>
                    <span class="rounded-full bg-cafien-success-soft px-2.5 py-0.5 text-[11px] font-semibold text-cafien-success">
                        Live Database
                    </span>
                </div>
                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-xl bg-cafien-cream/60 p-4">
                        <dt class="text-xs font-medium text-cafien-muted">Internal Team (Owner, Admin, Staff)</dt>
                        <dd class="mt-1 text-2xl font-bold text-cafien-espresso">
                            {{ props.directory.internalAccounts }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-cafien-cream/60 p-4">
                        <dt class="text-xs font-medium text-cafien-muted">Registered Customers</dt>
                        <dd class="mt-1 text-2xl font-bold text-cafien-espresso">
                            {{ props.directory.customerAccounts }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-cafien-cream/60 p-4">
                        <dt class="text-xs font-medium text-cafien-muted">Total Active Accounts</dt>
                        <dd class="mt-1 text-2xl font-bold text-cafien-espresso">
                            {{ props.directory.totalAccounts }}
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- Two-Column Workspace Panels -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left Column: Occupancy + Reservations -->
                <div class="space-y-6 lg:col-span-8">
                    <!-- Occupancy Overview -->
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-cafien-espresso">Occupancy Overview</h3>
                                <p class="text-xs text-cafien-muted">
                                    Live table status from Cafien camera and ROI monitoring
                                </p>
                            </div>
                            <Link
                                :href="route('manage.monitoring.index')"
                                class="text-xs font-semibold text-cafien-caramel-dark hover:underline"
                            >
                                Open Monitoring
                            </Link>
                        </div>

                        <div
                            v-if="props.occupancySummary?.status === 'live'"
                            class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3"
                        >
                            <div class="rounded-xl bg-cafien-cream/60 p-4">
                                <p class="text-xs font-medium text-cafien-muted">Crowd Level</p>
                                <p class="mt-1 text-xl font-bold text-cafien-espresso">
                                    {{ props.occupancySummary.crowd_level ?? '-' }}
                                </p>
                            </div>
                            <div class="rounded-xl bg-cafien-cream/60 p-4">
                                <p class="text-xs font-medium text-cafien-muted">Occupancy Rate</p>
                                <p class="mt-1 text-xl font-bold text-cafien-espresso">
                                    {{ props.occupancySummary.occupancy_percentage ?? 0 }}%
                                </p>
                            </div>
                            <div class="rounded-xl bg-cafien-cream/60 p-4">
                                <p class="text-xs font-medium text-cafien-muted">Available / Active</p>
                                <p class="mt-1 text-xl font-bold text-cafien-success">
                                    {{ props.occupancySummary.available_tables ?? 0 }} / {{ props.occupancySummary.total_active_tables ?? 0 }}
                                </p>
                            </div>
                        </div>

                        <div v-else class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-10 text-center">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-cafien-cream text-cafien-muted">
                                <Armchair class="h-5 w-5" aria-hidden="true" />
                            </div>
                            <p class="mt-3 text-sm font-semibold text-cafien-espresso">
                                {{ props.occupancySummary?.label || 'Monitoring belum aktif' }}
                            </p>
                            <p class="mt-1 max-w-md text-xs leading-relaxed text-cafien-muted">
                                Configure cameras and ROI polygons, then start the Python AI worker to stream live occupancy updates.
                            </p>
                        </div>
                    </section>

                    <!-- Reservation Overview -->
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-cafien-espresso">Reservation Overview</h3>
                                <p class="text-xs text-cafien-muted">
                                    Upcoming pending and confirmed guest bookings
                                </p>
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
                                        ({{ res.tables.map((t) => t.table_number).join(', ') }})
                                    </p>
                                </div>
                                <ReservationStatusBadge :status="res.status" />
                            </li>
                        </ul>

                        <div v-else class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-10 text-center">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-cafien-cream text-cafien-muted">
                                <CalendarClock class="h-5 w-5" aria-hidden="true" />
                            </div>
                            <p class="mt-3 text-sm font-semibold text-cafien-espresso">
                                No upcoming reservations yet
                            </p>
                            <p class="mt-1 max-w-md text-xs leading-relaxed text-cafien-muted">
                                New customer bookings will appear here automatically.
                            </p>
                        </div>
                    </section>
                </div>

                <!-- Right Column: Monitoring Status, Recent Activity, Quick Actions -->
                <div class="space-y-6 lg:col-span-4">
                    <!-- Monitoring Status -->
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold text-cafien-espresso">Monitoring Status</h3>
                            <Link
                                :href="route('manage.cameras.index')"
                                class="text-xs font-semibold text-cafien-caramel-dark hover:underline"
                            >
                                Cameras
                            </Link>
                        </div>
                        <div class="mt-4 rounded-xl border border-cafien-cream-deep bg-cafien-cream/50 p-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cafien-espresso/10 text-cafien-espresso">
                                    <Activity v-if="props.occupancySummary?.status === 'live'" class="h-4 w-4 text-cafien-success" aria-hidden="true" />
                                    <CameraOff v-else class="h-4 w-4" aria-hidden="true" />
                                </div>
                                <div>
                                    <p class="text-sm font-semibold capitalize text-cafien-espresso">
                                        {{ props.occupancySummary?.status ?? 'offline' }}
                                    </p>
                                    <p class="text-xs text-cafien-muted">
                                        {{ props.occupancySummary?.label ?? 'Monitoring belum aktif' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Recent Activity -->
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold text-cafien-espresso">Recent Activity</h3>
                            <Link
                                :href="route('manage.reports.index')"
                                class="text-xs font-semibold text-cafien-caramel-dark hover:underline"
                            >
                                Full Audit
                            </Link>
                        </div>
                        <ul v-if="props.recentActivities && props.recentActivities.length > 0" class="mt-4 divide-y divide-cafien-cream-deep/70 text-xs">
                            <li v-for="act in props.recentActivities" :key="act.id" class="py-2.5">
                                <p class="font-semibold text-cafien-espresso">{{ act.description }}</p>
                                <p class="mt-0.5 text-cafien-muted">{{ act.actor_name }} · {{ act.action }}</p>
                            </li>
                        </ul>
                        <div v-else class="mt-4 flex flex-col items-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/35 px-4 py-7 text-center">
                            <Clock class="h-5 w-5 text-cafien-muted" aria-hidden="true" />
                            <p class="mt-2 text-xs font-medium text-cafien-espresso">No activity recorded yet</p>
                            <p class="mt-1 text-xs text-cafien-muted">
                                Admin actions on settings, cameras, reservations, and roles will appear here.
                            </p>
                        </div>
                    </section>

                    <!-- Quick Actions -->
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <h3 class="text-base font-semibold text-cafien-espresso">Quick Actions</h3>
                        <div class="mt-4 space-y-2.5">
                            <Link
                                :href="route('manage.users.index')"
                                class="flex items-center justify-between rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-3 text-sm font-medium text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            >
                                <span class="flex items-center gap-2.5">
                                    <Users class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                                    Manage Team Roles
                                </span>
                            </Link>
                            <Link
                                :href="route('profile.edit')"
                                class="flex items-center justify-between rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-3 text-sm font-medium text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            >
                                <span class="flex items-center gap-2.5">
                                    <User class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                                    Manage Account Profile
                                </span>
                            </Link>
                            <Link
                                :href="route('home')"
                                class="flex items-center justify-between rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-3 text-sm font-medium text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            >
                                <span class="flex items-center gap-2.5">
                                    <ExternalLink class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                                    View Public Website
                                </span>
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
