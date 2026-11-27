<script setup lang="ts">
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { BarChart3, Calendar, Clock, ShieldCheck } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

interface DailyOccupancyRow {
    date: string;
    samples: number;
    avg_occupancy_pct: number;
    peak_occupancy_pct: number;
    avg_occupied_tables: number;
}

interface BusyHourRow {
    hour: number;
    label: string;
    samples: number;
    avg_occupancy_pct: number;
    peak_occupancy_pct: number;
}

interface ActivityLogRow {
    id: number;
    action: string;
    subject_type: string | null;
    subject_id: number | null;
    description: string;
    actor_name: string;
    actor_email: string | null;
    created_at: string | null;
}

const props = defineProps<{
    filters: {
        from: string;
        to: string;
    };
    timezone: string;
    occupancySummary: {
        total_snapshots: number;
        min_samples_for_busy_hours: number;
        has_enough_busy_hours_data: boolean;
        overall_avg_pct: number | null;
        overall_peak_pct: number | null;
    };
    dailyOccupancy: DailyOccupancyRow[];
    busyHours: BusyHourRow[];
    reservationStats: {
        total: number;
        pending: number;
        confirmed: number;
        completed: number;
        cancelled: number;
        no_show: number;
        cancellation_rate: number | null;
        no_show_rate: number | null;
        total_guests: number;
    };
    canViewAuditLogs: boolean;
    activityLogs: ActivityLogRow[];
}>();

const fromDate = ref(props.filters.from);
const toDate = ref(props.filters.to);
const filtering = ref(false);

const applyRange = () => {
    if (filtering.value) return;
    filtering.value = true;
    router.get(
        route('manage.reports.index'),
        { from: fromDate.value, to: toDate.value },
        {
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                filtering.value = false;
            },
        }
    );
};

const formatDateTime = (iso: string | null): string => {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(d);
};
</script>

<template>
    <Head title="Operational Reports" />

    <AdminLayout title="Operational Reports" breadcrumb="Reports">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Date Range Filter Strip -->
            <section
                aria-label="Report date filter"
                class="flex flex-col gap-4 rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5 lg:flex-row lg:items-end lg:justify-between"
            >
                <div>
                    <h2 class="text-base font-bold text-cafien-espresso">Actual Historical Performance</h2>
                    <p class="mt-0.5 text-xs text-cafien-muted">
                        All metrics reflect recorded occupancy snapshots and reservations in {{ props.timezone }}. No estimated or extrapolated figures are shown.
                    </p>
                </div>

                <form class="flex flex-wrap items-end gap-3" @submit.prevent="applyRange">
                    <div>
                        <label for="report-from" class="block text-xs font-semibold text-cafien-ink">From Date</label>
                        <input
                            id="report-from"
                            v-model="fromDate"
                            type="date"
                            required
                            class="mt-1 min-h-[44px] rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm text-cafien-ink focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        />
                    </div>
                    <div>
                        <label for="report-to" class="block text-xs font-semibold text-cafien-ink">To Date</label>
                        <input
                            id="report-to"
                            v-model="toDate"
                            type="date"
                            required
                            :min="fromDate"
                            class="mt-1 min-h-[44px] rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm text-cafien-ink focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        />
                    </div>
                    <button
                        type="submit"
                        :disabled="filtering"
                        class="min-h-[44px] rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-55"
                    >
                        {{ filtering ? 'Loading...' : 'Apply Range' }}
                    </button>
                </form>
            </section>

            <!-- Reservation Summary Breakdown -->
            <section aria-label="Reservation performance" class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-cafien-cream-deep pb-3">
                    <div class="flex items-center gap-2">
                        <Calendar class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                        <h3 class="text-sm font-bold text-cafien-espresso">Reservations ({{ props.filters.from }} to {{ props.filters.to }})</h3>
                    </div>
                    <span class="text-xs font-medium text-cafien-muted">
                        Expected / served guests: {{ props.reservationStats.total_guests }}
                    </span>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <div class="rounded-xl bg-cafien-cream/60 p-3.5">
                        <dt class="text-xs font-medium text-cafien-muted">Total Bookings</dt>
                        <dd class="mt-1 text-xl font-bold text-cafien-espresso">{{ props.reservationStats.total }}</dd>
                    </div>
                    <div class="rounded-xl bg-cafien-cream/60 p-3.5">
                        <dt class="text-xs font-medium text-cafien-muted">Confirmed</dt>
                        <dd class="mt-1 text-xl font-bold text-cafien-espresso">{{ props.reservationStats.confirmed }}</dd>
                    </div>
                    <div class="rounded-xl bg-cafien-cream/60 p-3.5">
                        <dt class="text-xs font-medium text-cafien-muted">Completed</dt>
                        <dd class="mt-1 text-xl font-bold text-cafien-success">{{ props.reservationStats.completed }}</dd>
                    </div>
                    <div class="rounded-xl bg-cafien-cream/60 p-3.5">
                        <dt class="text-xs font-medium text-cafien-muted">Pending</dt>
                        <dd class="mt-1 text-xl font-bold text-cafien-warning">{{ props.reservationStats.pending }}</dd>
                    </div>
                    <div class="rounded-xl bg-cafien-cream/60 p-3.5">
                        <dt class="text-xs font-medium text-cafien-muted">Cancellation Rate</dt>
                        <dd class="mt-1 text-xl font-bold text-cafien-espresso">
                            {{ props.reservationStats.cancellation_rate !== null ? `${props.reservationStats.cancellation_rate}%` : '-' }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-cafien-cream/60 p-3.5">
                        <dt class="text-xs font-medium text-cafien-muted">No-Show Rate</dt>
                        <dd class="mt-1 text-xl font-bold text-cafien-espresso">
                            {{ props.reservationStats.no_show_rate !== null ? `${props.reservationStats.no_show_rate}%` : '-' }}
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- Primary Focal Point: Daily Occupancy & Observed Busy Hours -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Daily Occupancy Summary Table -->
                <section
                    aria-label="Daily occupancy summary"
                    class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite lg:col-span-7"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-cafien-cream-deep px-5 py-4">
                        <div class="flex items-center gap-2">
                            <BarChart3 class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                            <h3 class="text-sm font-bold text-cafien-espresso">Daily Occupancy Summary</h3>
                        </div>
                        <span class="text-xs text-cafien-muted">
                            {{ props.occupancySummary.total_snapshots }} recorded snapshots
                        </span>
                    </div>

                    <div v-if="props.dailyOccupancy.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-cafien-cream-deep text-left text-sm">
                            <thead class="bg-cafien-cream/60 text-xs font-semibold text-cafien-muted">
                                <tr>
                                    <th class="px-5 py-3">Date</th>
                                    <th class="px-5 py-3">Avg Occupancy</th>
                                    <th class="px-5 py-3">Peak</th>
                                    <th class="px-5 py-3">Avg Occupied Tables</th>
                                    <th class="px-5 py-3">Samples</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-cafien-cream-deep/70">
                                <tr v-for="row in props.dailyOccupancy" :key="row.date">
                                    <td class="px-5 py-3 font-semibold text-cafien-espresso">{{ row.date }}</td>
                                    <td class="px-5 py-3 text-cafien-ink">{{ row.avg_occupancy_pct }}%</td>
                                    <td class="px-5 py-3 font-semibold text-cafien-caramel-dark">{{ row.peak_occupancy_pct }}%</td>
                                    <td class="px-5 py-3 text-cafien-muted">{{ row.avg_occupied_tables }}</td>
                                    <td class="px-5 py-3 text-cafien-muted">{{ row.samples }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <p class="text-sm font-semibold text-cafien-espresso">No occupancy snapshots in this range</p>
                        <p class="mt-1 text-xs text-cafien-muted">
                            Snapshots are recorded periodically while the Python AI monitoring service is connected and active.
                        </p>
                    </div>
                </section>

                <!-- Observed Busy Hours (Honest Guard) -->
                <section
                    aria-label="Observed busy hours"
                    class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5 lg:col-span-5"
                >
                    <div class="flex items-center gap-2 border-b border-cafien-cream-deep pb-3">
                        <Clock class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                        <h3 class="text-sm font-bold text-cafien-espresso">Observed Busy Hours (Actual)</h3>
                    </div>

                    <div v-if="props.occupancySummary.has_enough_busy_hours_data && props.busyHours.length > 0" class="mt-4 space-y-3">
                        <div v-for="slot in props.busyHours.slice(0, 8)" :key="slot.hour" class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-cafien-espresso">{{ slot.label }}</span>
                                <span class="text-cafien-muted">
                                    Avg {{ slot.avg_occupancy_pct }}% (peak {{ slot.peak_occupancy_pct }}%, n={{ slot.samples }})
                                </span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-cafien-cream">
                                <div
                                    class="h-full rounded-full bg-cafien-caramel"
                                    :style="{ width: `${Math.min(100, Math.max(4, slot.avg_occupancy_pct))}%` }"
                                />
                            </div>
                        </div>
                    </div>

                    <div v-else class="py-10 text-center">
                        <p class="text-sm font-semibold text-cafien-espresso">Data historis belum mencukupi</p>
                        <p class="mt-1 text-xs leading-relaxed text-cafien-muted">
                            Diperlukan minimal {{ props.occupancySummary.min_samples_for_busy_hours }} snapshot okupansi dalam rentang tanggal ini sebelum jam ramai aktual ditampilkan (saat ini: {{ props.occupancySummary.total_snapshots }}).
                        </p>
                    </div>
                </section>
            </div>

            <!-- Admin Activity Audit Logs (Owner & Admin only) -->
            <section
                v-if="props.canViewAuditLogs"
                aria-label="Admin activity audit logs"
                class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite"
            >
                <div class="flex items-center justify-between border-b border-cafien-cream-deep px-5 py-4">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                        <h3 class="text-sm font-bold text-cafien-espresso">Admin Activity Audit Log</h3>
                    </div>
                    <span class="text-xs text-cafien-muted">Latest {{ props.activityLogs.length }} events</span>
                </div>

                <div v-if="props.activityLogs.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-cafien-cream-deep text-left text-sm">
                        <thead class="bg-cafien-cream/60 text-xs font-semibold text-cafien-muted">
                            <tr>
                                <th class="px-5 py-3">Timestamp</th>
                                <th class="px-5 py-3">Actor</th>
                                <th class="px-5 py-3">Action</th>
                                <th class="px-5 py-3">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-cafien-cream-deep/70 text-xs">
                            <tr v-for="log in props.activityLogs" :key="log.id">
                                <td class="whitespace-nowrap px-5 py-3 text-cafien-muted">
                                    {{ formatDateTime(log.created_at) }}
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-cafien-espresso">{{ log.actor_name }}</p>
                                    <p v-if="log.actor_email" class="text-[11px] text-cafien-muted">{{ log.actor_email }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-md bg-cafien-cream px-2 py-0.5 font-semibold text-cafien-roast">
                                        {{ log.action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-cafien-ink">{{ log.description }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-5 py-10 text-center">
                    <p class="text-sm font-semibold text-cafien-espresso">No audit events in this date range</p>
                    <p class="mt-1 text-xs text-cafien-muted">
                        Changes to settings, cameras, ROIs, reservations, and user roles are logged automatically.
                    </p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
