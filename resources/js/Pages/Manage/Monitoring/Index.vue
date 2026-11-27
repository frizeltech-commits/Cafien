<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Activity,
    AlertTriangle,
    Pause,
    Play,
    RefreshCw,
    Video,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { AdminMonitoringPayload } from '@/types';

const props = defineProps<{
    initialMonitoring: AdminMonitoringPayload;
    canConfigureCameras: boolean;
}>();

const monitoring = ref<AdminMonitoringPayload>(props.initialMonitoring);
const refreshing = ref(false);
const fetchError = ref<string | null>(null);
const autoRefresh = ref(true);
let pollTimer: number | null = null;

const summary = computed(() => monitoring.value.summary);
const isLive = computed(() => summary.value.status === 'live');

const formatTime = (iso: string | null): string => {
    if (!iso) return 'Never';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return 'Never';
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'short',
        timeStyle: 'medium',
    }).format(d);
};

const fetchMonitoring = async () => {
    if (refreshing.value) return;
    refreshing.value = true;
    fetchError.value = null;

    try {
        const res = await axios.get<AdminMonitoringPayload>(route('manage.monitoring.data'));
        monitoring.value = res.data;
    } catch {
        fetchError.value = 'Unable to refresh live monitoring telemetry. Check your connection and retry.';
    } finally {
        refreshing.value = false;
    }
};

const schedulePolling = () => {
    if (pollTimer !== null) {
        window.clearInterval(pollTimer);
        pollTimer = null;
    }
    if (!autoRefresh.value) return;
    const interval = Math.max(4000, monitoring.value.poll_interval_ms || 5000);
    pollTimer = window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            void fetchMonitoring();
        }
    }, interval);
};

const toggleAutoRefresh = () => {
    autoRefresh.value = !autoRefresh.value;
    schedulePolling();
};

const statusBadge = (status: string) => {
    if (status === 'online' || status === 'processing' || status === 'available' || status === 'live') {
        return 'bg-cafien-success-soft text-cafien-success';
    }
    if (status === 'occupied') {
        return 'bg-cafien-espresso text-cafien-offwhite';
    }
    if (status === 'stale' || status === 'maintenance') {
        return 'bg-cafien-warning-soft text-cafien-warning';
    }
    if (status === 'error') {
        return 'bg-cafien-danger-soft text-cafien-danger';
    }
    return 'bg-cafien-cream text-cafien-muted';
};

onMounted(() => {
    schedulePolling();
});

onBeforeUnmount(() => {
    if (pollTimer !== null) {
        window.clearInterval(pollTimer);
    }
});
</script>

<template>
    <Head title="Live Occupancy Monitoring" />

    <AdminLayout title="Live Occupancy Monitoring" breadcrumb="Monitoring">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Top Operational Status & Polling Controls -->
            <section
                aria-label="Monitoring service controls"
                class="flex flex-col gap-4 rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold uppercase"
                            :class="statusBadge(summary.status)"
                        >
                            <Activity class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{{ summary.status }}</span>
                        </span>
                        <span class="text-sm font-bold text-cafien-espresso">{{ summary.label }}</span>
                        <span
                            v-if="isLive && summary.crowd_level"
                            class="rounded-lg bg-cafien-cream px-2.5 py-1 text-xs font-semibold text-cafien-roast"
                        >
                            Crowd: {{ summary.crowd_level }} ({{ summary.occupancy_percentage }}%)
                        </span>
                    </div>
                    <p class="text-xs text-cafien-muted">
                        Last camera heartbeat: {{ formatTime(summary.last_updated_at) }} · Stale threshold: {{ monitoring.stale_after_seconds }}s
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        v-if="props.canConfigureCameras"
                        :href="route('manage.cameras.index')"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    >
                        <Video class="h-4 w-4" aria-hidden="true" />
                        <span>Cameras &amp; ROI</span>
                    </Link>

                    <button
                        type="button"
                        :aria-pressed="!autoRefresh"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm font-semibold text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        @click="toggleAutoRefresh"
                    >
                        <Pause v-if="autoRefresh" class="h-4 w-4" aria-hidden="true" />
                        <Play v-else class="h-4 w-4" aria-hidden="true" />
                        <span>{{ autoRefresh ? 'Pause Poll' : 'Resume Poll' }}</span>
                    </button>

                    <button
                        type="button"
                        :disabled="refreshing"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-55"
                        @click="fetchMonitoring"
                    >
                        <RefreshCw class="h-4 w-4" :class="refreshing ? 'animate-spin' : ''" aria-hidden="true" />
                        <span>Refresh</span>
                    </button>
                </div>
            </section>

            <!-- Fetch Error State -->
            <div
                v-if="fetchError"
                role="alert"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-cafien-danger/30 bg-cafien-danger-soft px-4 py-3 text-sm font-medium text-cafien-danger"
            >
                <div class="flex items-center gap-2">
                    <AlertTriangle class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>{{ fetchError }}</span>
                </div>
                <button
                    type="button"
                    class="rounded-lg border border-cafien-danger/30 bg-cafien-offwhite px-3 py-1.5 text-xs font-semibold text-cafien-danger"
                    @click="fetchMonitoring"
                >
                    Retry
                </button>
            </div>

            <!-- Camera Health Strip -->
            <section aria-label="Camera worker health" class="space-y-3">
                <h2 class="text-sm font-bold text-cafien-espresso">AI Camera Workers</h2>

                <div v-if="monitoring.cameras.length > 0" class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="cam in monitoring.cameras"
                        :key="cam.id"
                        class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-bold text-cafien-espresso">{{ cam.name }}</h3>
                                <p class="mt-0.5 truncate text-xs text-cafien-muted">{{ cam.source_path_masked }}</p>
                            </div>
                            <span
                                class="shrink-0 rounded-lg px-2.5 py-0.5 text-xs font-semibold capitalize"
                                :class="statusBadge(cam.effective_status)"
                            >
                                {{ cam.effective_status }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-cafien-cream-deep pt-2.5 text-xs text-cafien-muted">
                            <span>{{ cam.active_regions_count }}/{{ cam.regions_count }} active ROIs</span>
                            <span>Last sync: {{ formatTime(cam.last_processed_at) }}</span>
                        </div>
                        <p v-if="cam.last_error" class="mt-2 rounded-lg bg-cafien-danger-soft px-2.5 py-1.5 text-xs text-cafien-danger">
                            {{ cam.last_error }}
                        </p>
                    </article>
                </div>

                <div
                    v-else
                    class="rounded-2xl border border-dashed border-cafien-cream-deep bg-cafien-offwhite px-5 py-8 text-center"
                >
                    <p class="text-sm font-semibold text-cafien-espresso">No camera sources configured</p>
                    <p class="mt-1 text-xs text-cafien-muted">
                        Register a camera and map table ROIs so the Python AI service can stream occupancy updates.
                    </p>
                </div>
            </section>

            <!-- Primary Focal Point: Table Operations Matrix + Recent Status Changes -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Live Table Operations Matrix -->
                <section
                    aria-label="Live table occupancy matrix"
                    class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite lg:col-span-8"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-cafien-cream-deep px-5 py-4">
                        <div>
                            <h2 class="text-base font-bold text-cafien-espresso">Table Occupancy Matrix</h2>
                            <p class="text-xs text-cafien-muted">
                                Operational status, AI occupancy, and scheduled reservations are tracked independently.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-cafien-roast">
                            <span>Available: {{ isLive && summary.available_tables !== null ? summary.available_tables : '-' }}</span>
                            <span>·</span>
                            <span>Occupied: {{ isLive && summary.occupied_tables !== null ? summary.occupied_tables : '-' }}</span>
                        </div>
                    </div>

                    <div v-if="monitoring.tables.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-cafien-cream-deep text-left text-sm">
                            <thead class="bg-cafien-cream/60 text-xs font-semibold text-cafien-muted">
                                <tr>
                                    <th class="px-5 py-3">Table</th>
                                    <th class="px-5 py-3">Operational</th>
                                    <th class="px-5 py-3">AI Occupancy</th>
                                    <th class="px-5 py-3">Confidence</th>
                                    <th class="px-5 py-3">Reservation Now</th>
                                    <th class="px-5 py-3">ROI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-cafien-cream-deep/70">
                                <tr v-for="table in monitoring.tables" :key="table.id" class="hover:bg-cafien-cream/30">
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-cafien-espresso">{{ table.table_number }}</p>
                                        <p class="text-xs text-cafien-muted">{{ table.location }} · {{ table.capacity }} seats</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span
                                            class="inline-flex rounded-lg px-2.5 py-0.5 text-xs font-semibold capitalize"
                                            :class="statusBadge(table.operational_status === 'active' ? 'online' : table.operational_status)"
                                        >
                                            {{ table.operational_status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span
                                            class="inline-flex rounded-lg px-2.5 py-0.5 text-xs font-semibold capitalize"
                                            :class="statusBadge(table.occupancy_status)"
                                        >
                                            {{ table.occupancy_status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs font-medium text-cafien-ink">
                                        {{
                                            isLive && table.confidence !== null
                                                ? `${Math.round(table.confidence * 100)}%`
                                                : '-'
                                        }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <span
                                            v-if="table.has_active_reservation"
                                            class="rounded-lg bg-cafien-caramel/15 px-2.5 py-0.5 font-semibold text-cafien-caramel-dark"
                                        >
                                            Reserved now
                                        </span>
                                        <span v-else class="text-cafien-muted">None</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <span
                                            :class="table.has_active_roi ? 'font-semibold text-cafien-success' : 'text-cafien-muted'"
                                        >
                                            {{ table.has_active_roi ? 'Mapped' : 'Unmapped' }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <p class="text-sm font-semibold text-cafien-espresso">No tables registered</p>
                        <p class="mt-1 text-xs text-cafien-muted">Add floor tables in Tables Management to monitor occupancy.</p>
                    </div>
                </section>

                <!-- Recent Occupancy State Changes -->
                <aside
                    aria-label="Recent occupancy state transitions"
                    class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5 lg:col-span-4"
                >
                    <h2 class="border-b border-cafien-cream-deep pb-3 text-sm font-bold text-cafien-espresso">
                        Recent State Transitions
                    </h2>

                    <ul v-if="monitoring.recentLogs.length > 0" class="mt-3 divide-y divide-cafien-cream-deep/70">
                        <li v-for="log in monitoring.recentLogs" :key="log.id" class="py-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-cafien-espresso">{{ log.table_number }}</span>
                                <span
                                    class="rounded-md px-2 py-0.5 text-[11px] font-semibold capitalize"
                                    :class="statusBadge(log.status)"
                                >
                                    {{ log.status }}
                                </span>
                            </div>
                            <p class="mt-1 text-cafien-muted">
                                {{ log.previous_status ? `${log.previous_status} to ${log.status}` : `Initial: ${log.status}` }}
                                <span v-if="log.confidence !== null"> · {{ Math.round(log.confidence * 100) }}%</span>
                            </p>
                            <p class="mt-0.5 text-[11px] text-cafien-muted">
                                {{ formatTime(log.detected_at) }}
                            </p>
                        </li>
                    </ul>

                    <div v-else class="py-10 text-center">
                        <p class="text-sm font-semibold text-cafien-espresso">No transitions recorded yet</p>
                        <p class="mt-1 text-xs text-cafien-muted">
                            State changes appear here once the Python AI worker pushes occupancy updates.
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    </AdminLayout>
</template>
