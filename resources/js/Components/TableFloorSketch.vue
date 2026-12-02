<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertTriangle,
    Armchair,
    CalendarClock,
    Eye,
    Pause,
    Play,
    RefreshCw,
    ShieldCheck,
    Users,
    Video,
    VideoOff,
} from 'lucide-vue-next';
import type { PublicOccupancyPayload, PublicOccupancyTable } from '@/types';

type VisualTableStatus = 'occupied' | 'available' | 'maintenance' | 'unknown';

const props = withDefaults(
    defineProps<{
        initialOccupancy: PublicOccupancyPayload;
        compactHeading?: boolean;
    }>(),
    {
        compactHeading: false,
    }
);

const occupancy = ref<PublicOccupancyPayload>(props.initialOccupancy);
const refreshing = ref(false);
const fetchError = ref<string | null>(null);
const autoRefresh = ref(true);
const demoPreviewMode = ref(false);
const selectedArea = ref<string>('all');
const statusFilter = ref<'all' | 'available' | 'occupied'>('all');
const selectedTableId = ref<number | null>(null);
let pollTimer: number | null = null;

// Real-time Privacy-Blurred Live Video State (on-demand + ETag 304 + sequential non-overlapping fetch)
const showLiveVideo = ref(true);
const videoStarted = ref(false);
const videoPlaying = ref(false);
const activeVideoFrameSrc = ref<string | null>(null);
const videoLoading = ref(false);
const videoError = ref(false);
const videoUpdatedAt = ref<string | null>(null);
const videoPausedByTab = ref(false);
let lastFrameEtag: string | null = null;
let videoTimer: number | null = null;
let videoAbortController: AbortController | null = null;

const summary = computed(() => occupancy.value.summary);
const isLive = computed(() => summary.value.status === 'live');
const isDemoPreview = computed(() => !isLive.value && demoPreviewMode.value);
const liveVideo = computed(() => occupancy.value.live_video ?? {
    enabled: false,
    available: false,
    frame_url: null,
    camera_name: null,
    refresh_interval_ms: 2500,
    privacy_blur: true,
});
const canStreamLiveVideo = computed(() => isLive.value && liveVideo.value.enabled && liveVideo.value.available && Boolean(liveVideo.value.frame_url));

const visibleOperationalTables = computed(() =>
    occupancy.value.tables.filter((t) => t.operational_status !== 'inactive')
);

// Deterministic sample occupancy states used ONLY when the user explicitly toggles Demo Preview while cameras are offline
const getVisualStatus = (table: PublicOccupancyTable, index: number): VisualTableStatus => {
    if (table.operational_status === 'maintenance') {
        return 'maintenance';
    }
    if (isLive.value) {
        return table.occupancy_status;
    }
    if (isDemoPreview.value) {
        // Alternate clearly between occupied (red) and available (green) so visitors can inspect both sketch states
        return index % 3 === 0 || index % 5 === 2 ? 'occupied' : 'available';
    }
    return 'unknown';
};

const enrichedTables = computed(() =>
    visibleOperationalTables.value.map((table, idx) => ({
        ...table,
        visualStatus: getVisualStatus(table, idx),
    }))
);

const areaOptions = computed(() => {
    const names = new Set<string>();
    for (const t of enrichedTables.value) {
        names.add(t.location || 'Main Area');
    }
    return Array.from(names);
});

const filteredTables = computed(() =>
    enrichedTables.value.filter((t) => {
        if (selectedArea.value !== 'all' && (t.location || 'Main Area') !== selectedArea.value) {
            return false;
        }
        if (statusFilter.value === 'available' && t.visualStatus !== 'available') {
            return false;
        }
        if (statusFilter.value === 'occupied' && t.visualStatus !== 'occupied') {
            return false;
        }
        return true;
    })
);

const groupedZones = computed(() => {
    const map = new Map<string, typeof filteredTables.value>();
    for (const table of filteredTables.value) {
        const key = table.location || 'Main Area';
        const list = map.get(key) ?? [];
        list.push(table);
        map.set(key, list);
    }
    return Array.from(map.entries()).map(([area, tables]) => ({
        area,
        tables,
    }));
});

const selectedTable = computed(() => {
    if (selectedTableId.value !== null) {
        const match = enrichedTables.value.find((t) => t.id === selectedTableId.value);
        if (match) return match;
    }
    return filteredTables.value[0] ?? enrichedTables.value[0] ?? null;
});

watch(
    enrichedTables,
    (list) => {
        if (list.length > 0 && selectedTableId.value === null) {
            selectedTableId.value = list[0].id;
        }
    },
    { immediate: true }
);

const displayMetrics = computed(() => {
    const activeTables = enrichedTables.value.filter((t) => t.operational_status === 'active');
    const totalActive = activeTables.length;

    if (isLive.value) {
        return {
            totalActive: summary.value.total_active_tables ?? totalActive,
            available: summary.value.available_tables,
            occupied: summary.value.occupied_tables,
            percentage: summary.value.occupancy_percentage,
            crowdLabel: summary.value.crowd_level ?? 'Tidak tersedia',
            crowdCode: summary.value.crowd_level_code ?? null,
        };
    }

    if (isDemoPreview.value && totalActive > 0) {
        const occupied = activeTables.filter((t) => t.visualStatus === 'occupied').length;
        const available = activeTables.filter((t) => t.visualStatus === 'available').length;
        const pct = Math.round((occupied / totalActive) * 1000) / 10;
        const crowd =
            pct <= occupancy.value.thresholds.quiet_max
                ? { label: 'Sepi (Demo)', code: 'quiet' as const }
                : pct <= occupancy.value.thresholds.normal_max
                  ? { label: 'Normal (Demo)', code: 'normal' as const }
                  : { label: 'Ramai (Demo)', code: 'busy' as const };
        return {
            totalActive,
            available,
            occupied,
            percentage: pct,
            crowdLabel: crowd.label,
            crowdCode: crowd.code,
        };
    }

    return {
        totalActive: summary.value.total_active_tables ?? (totalActive > 0 ? totalActive : null),
        available: null,
        occupied: null,
        percentage: null,
        crowdLabel: 'Belum aktif',
        crowdCode: null,
    };
});

const statusPalette = (status: VisualTableStatus) => {
    if (status === 'occupied') {
        return {
            label: 'Ada Orang',
            shortLabel: 'Terisi',
            surface: '#FEE4E2',
            tableFill: '#FECDCA',
            stroke: '#B42318',
            chairFill: '#FDA29B',
            personFill: '#912018',
            badgeBg: 'bg-[#B42318] text-white',
            cardRing: 'border-[#D92D20]/45 bg-[#FFF6F5] hover:border-[#B42318]',
            selectedRing: 'ring-2 ring-[#B42318] border-[#B42318] bg-[#FEF3F2]',
        };
    }
    if (status === 'available') {
        return {
            label: 'Kosong',
            shortLabel: 'Tersedia',
            surface: '#ECFDF3',
            tableFill: '#D1FADF',
            stroke: '#166534',
            chairFill: '#A6F4C5',
            personFill: 'none',
            badgeBg: 'bg-[#166534] text-white',
            cardRing: 'border-[#16A34A]/40 bg-[#F6FEF9] hover:border-[#166534]',
            selectedRing: 'ring-2 ring-[#166534] border-[#166534] bg-[#ECFDF3]',
        };
    }
    if (status === 'maintenance') {
        return {
            label: 'Maintenance',
            shortLabel: 'Perbaikan',
            surface: '#FEF3C7',
            tableFill: '#FDE68A',
            stroke: '#B45309',
            chairFill: '#FCD34D',
            personFill: 'none',
            badgeBg: 'bg-[#B45309] text-white',
            cardRing: 'border-[#D97706]/40 bg-[#FFFBEB] hover:border-[#B45309]',
            selectedRing: 'ring-2 ring-[#B45309] border-[#B45309] bg-[#FEF3C7]',
        };
    }
    return {
        label: 'Belum Terdeteksi',
        shortLabel: 'Offline',
        surface: '#F1F5F9',
        tableFill: '#E2E8F0',
        stroke: '#64748B',
        chairFill: '#CBD5E1',
        personFill: 'none',
        badgeBg: 'bg-slate-700 text-white',
        cardRing: 'border-slate-200 bg-white hover:border-brand-400',
        selectedRing: 'ring-2 ring-brand-600 border-brand-600 bg-brand-50/70',
    };
};

// Geometry preset based on real seat capacity
const tableShapeType = (capacity: number): 'round-2' | 'rect-4' | 'long-6' => {
    if (capacity <= 2) return 'round-2';
    if (capacity <= 4) return 'rect-4';
    return 'long-6';
};

const formatTimestamp = (iso: string | null): string => {
    if (!iso) return 'Belum ada pembaruan';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return 'Belum ada pembaruan';
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(d);
};

const fetchLiveOccupancy = async () => {
    if (refreshing.value) return;
    refreshing.value = true;
    fetchError.value = null;

    try {
        const res = await axios.get<PublicOccupancyPayload>(route('public.occupancy.data'));
        occupancy.value = res.data;
        if (res.data.summary.status === 'live') {
            demoPreviewMode.value = false;
        }
    } catch {
        fetchError.value = 'Gagal memperbarui status meja. Periksa koneksi lalu coba lagi.';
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
    const interval = Math.max(5000, occupancy.value.poll_interval_ms || 10000);
    pollTimer = window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            void fetchLiveOccupancy();
        }
    }, interval);
};

const toggleAutoRefresh = () => {
    autoRefresh.value = !autoRefresh.value;
    schedulePolling();
};

const revokeVideoFrameUrl = () => {
    if (activeVideoFrameSrc.value && activeVideoFrameSrc.value.startsWith('blob:')) {
        URL.revokeObjectURL(activeVideoFrameSrc.value);
    }
    activeVideoFrameSrc.value = null;
    lastFrameEtag = null;
};

const clearVideoSchedule = () => {
    if (videoTimer !== null) {
        window.clearTimeout(videoTimer);
        videoTimer = null;
    }
    if (videoAbortController !== null) {
        videoAbortController.abort();
        videoAbortController = null;
    }
};

const formatVideoTime = (): string =>
    new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }).format(new Date());

const scheduleNextVideoTick = () => {
    if (videoTimer !== null) {
        window.clearTimeout(videoTimer);
        videoTimer = null;
    }
    if (
        !showLiveVideo.value ||
        !videoStarted.value ||
        !videoPlaying.value ||
        !canStreamLiveVideo.value ||
        document.visibilityState !== 'visible'
    ) {
        return;
    }
    const interval = Math.max(1500, liveVideo.value.refresh_interval_ms || 2500);
    videoTimer = window.setTimeout(() => {
        void loadNextVideoFrame();
    }, interval);
};

const loadNextVideoFrame = async () => {
    if (!canStreamLiveVideo.value || !liveVideo.value.frame_url) {
        clearVideoSchedule();
        revokeVideoFrameUrl();
        videoLoading.value = false;
        return;
    }
    if (document.visibilityState !== 'visible') {
        videoPausedByTab.value = true;
        return;
    }

    if (videoAbortController !== null) {
        videoAbortController.abort();
    }
    const controller = new AbortController();
    videoAbortController = controller;

    if (!activeVideoFrameSrc.value) {
        videoLoading.value = true;
    }

    try {
        const headers: Record<string, string> = {};
        if (lastFrameEtag) {
            headers['If-None-Match'] = lastFrameEtag;
        }

        const response = await fetch(liveVideo.value.frame_url, {
            method: 'GET',
            cache: 'no-cache',
            headers,
            signal: controller.signal,
        });

        if (response.status === 304) {
            // Frame unchanged: zero image bytes transferred
            videoLoading.value = false;
            videoError.value = false;
            videoPausedByTab.value = false;
            videoUpdatedAt.value = formatVideoTime();
        } else if (response.ok) {
            const blob = await response.blob();
            const nextObjectUrl = URL.createObjectURL(blob);
            const prevUrl = activeVideoFrameSrc.value;
            activeVideoFrameSrc.value = nextObjectUrl;
            if (prevUrl && prevUrl.startsWith('blob:')) {
                URL.revokeObjectURL(prevUrl);
            }
            const nextEtag = response.headers.get('ETag');
            if (nextEtag) {
                lastFrameEtag = nextEtag;
            }
            videoLoading.value = false;
            videoError.value = false;
            videoPausedByTab.value = false;
            videoUpdatedAt.value = formatVideoTime();
        } else {
            videoLoading.value = false;
            videoError.value = true;
        }
    } catch (err) {
        if (err instanceof DOMException && err.name === 'AbortError') {
            return;
        }
        videoLoading.value = false;
        videoError.value = true;
    } finally {
        if (videoAbortController === controller) {
            videoAbortController = null;
        }
        scheduleNextVideoTick();
    }
};

const startLiveVideo = () => {
    if (!canStreamLiveVideo.value) return;
    showLiveVideo.value = true;
    videoStarted.value = true;
    videoPlaying.value = true;
    videoError.value = false;
    videoPausedByTab.value = false;
    clearVideoSchedule();
    void loadNextVideoFrame();
};

const toggleVideoPlayback = () => {
    if (!videoStarted.value) {
        startLiveVideo();
        return;
    }
    videoPlaying.value = !videoPlaying.value;
    if (videoPlaying.value) {
        videoPausedByTab.value = false;
        clearVideoSchedule();
        void loadNextVideoFrame();
    } else {
        clearVideoSchedule();
    }
};

const handleVisibilityChange = () => {
    if (document.visibilityState === 'hidden') {
        if (videoStarted.value && videoPlaying.value) {
            videoPausedByTab.value = true;
            clearVideoSchedule();
        }
    } else if (document.visibilityState === 'visible') {
        if (videoStarted.value && videoPlaying.value && canStreamLiveVideo.value && showLiveVideo.value) {
            videoPausedByTab.value = false;
            clearVideoSchedule();
            void loadNextVideoFrame();
        }
    }
};

watch(
    [canStreamLiveVideo, showLiveVideo],
    ([streamable, visible]) => {
        if (!streamable) {
            clearVideoSchedule();
            revokeVideoFrameUrl();
            videoError.value = false;
            videoLoading.value = false;
            return;
        }
        if (visible && videoStarted.value && videoPlaying.value) {
            clearVideoSchedule();
            void loadNextVideoFrame();
        } else if (!visible) {
            clearVideoSchedule();
        }
    },
    { immediate: false }
);

onMounted(() => {
    schedulePolling();
    document.addEventListener('visibilitychange', handleVisibilityChange);
});

onBeforeUnmount(() => {
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    if (pollTimer !== null) {
        window.clearInterval(pollTimer);
    }
    clearVideoSchedule();
    revokeVideoFrameUrl();
});
</script>

<template>
    <div class="space-y-6">
        <!-- Top Status & Action Bar -->
        <div class="flex flex-col gap-4 border-b border-cafien-cream-deep pb-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 font-semibold uppercase"
                        :class="
                            isLive
                                ? 'border-[#16A34A]/35 bg-[#ECFDF3] text-[#166534]'
                                : isDemoPreview
                                  ? 'border-cafien-caramel/45 bg-cafien-cream text-cafien-roast'
                                  : summary.status === 'stale'
                                    ? 'border-cafien-warning/40 bg-cafien-warning-soft text-cafien-warning'
                                    : 'border-cafien-cream-deep bg-cafien-offwhite text-cafien-muted'
                        "
                    >
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="
                                isLive
                                    ? 'bg-[#16A34A]'
                                    : isDemoPreview
                                      ? 'bg-cafien-caramel'
                                      : summary.status === 'stale'
                                        ? 'bg-cafien-warning'
                                        : 'bg-cafien-muted'
                            "
                            aria-hidden="true"
                        />
                        <span>{{ isLive ? 'Live Monitoring' : isDemoPreview ? 'Pratinjau Demo' : summary.status }}</span>
                    </span>
                    <span class="font-medium text-cafien-muted">
                        Pembaruan terakhir: {{ formatTimestamp(summary.last_updated_at) }}
                    </span>
                </div>

                <h1
                    class="font-display font-semibold tracking-tight text-cafien-espresso"
                    :class="compactHeading ? 'text-3xl sm:text-4xl' : 'text-3xl sm:text-5xl'"
                >
                    Denah Live Meja Cafien
                </h1>
                <p class="max-w-2xl text-sm leading-relaxed text-cafien-muted">
                    Lihat ketersediaan kursi secara langsung dari sketsa denah ruang kami. Meja berwarna <strong class="font-semibold text-[#B42318]">merah</strong> berarti sedang ada pengunjung, sedangkan <strong class="font-semibold text-[#166534]">hijau</strong> menandakan meja kosong dan siap ditempati.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-if="!isLive"
                    type="button"
                    :aria-pressed="demoPreviewMode"
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    :class="
                        demoPreviewMode
                            ? 'border-cafien-caramel bg-cafien-caramel text-cafien-offwhite hover:bg-cafien-caramel-dark'
                            : 'border-cafien-cream-deep bg-cafien-offwhite text-cafien-espresso hover:border-cafien-caramel hover:bg-cafien-cream'
                    "
                    @click="demoPreviewMode = !demoPreviewMode"
                >
                    <Eye class="h-4 w-4" aria-hidden="true" />
                    <span>{{ demoPreviewMode ? 'Matikan Pratinjau Demo' : 'Pratinjau Warna (Demo)' }}</span>
                </button>

                <button
                    type="button"
                    :aria-pressed="!autoRefresh"
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-xs font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    @click="toggleAutoRefresh"
                >
                    <Pause v-if="autoRefresh" class="h-4 w-4" aria-hidden="true" />
                    <Play v-else class="h-4 w-4" aria-hidden="true" />
                    <span>{{ autoRefresh ? 'Jeda Auto-Refresh' : 'Lanjutkan Auto-Refresh' }}</span>
                </button>

                <button
                    type="button"
                    :disabled="refreshing"
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2 text-xs font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-55"
                    @click="fetchLiveOccupancy"
                >
                    <RefreshCw class="h-4 w-4" :class="refreshing ? 'animate-spin' : ''" aria-hidden="true" />
                    <span>{{ refreshing ? 'Memperbarui...' : 'Perbarui' }}</span>
                </button>
            </div>
        </div>

        <!-- Error State -->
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
                class="min-h-[36px] rounded-lg border border-cafien-danger/30 bg-cafien-offwhite px-3 py-1 text-xs font-semibold text-cafien-danger"
                @click="fetchLiveOccupancy"
            >
                Coba Lagi
            </button>
        </div>

        <!-- Honest Notice Banner when Offline, Stale, or in Demo Preview -->
        <div
            v-if="isDemoPreview"
            role="status"
            class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-cafien-caramel/40 bg-cafien-offwhite px-4 py-3 text-xs text-cafien-espresso"
        >
            <p>
                <strong class="font-bold text-cafien-caramel-dark">Mode Pratinjau Simulasi (Sample/Demo):</strong>
                Warna merah dan hijau di bawah adalah contoh tampilan sketsa meja sementara kamera monitoring sedang offline.
            </p>
            <button
                type="button"
                class="font-semibold text-cafien-espresso underline underline-offset-2 hover:text-cafien-caramel-dark"
                @click="demoPreviewMode = false"
            >
                Kembali ke status aktual
            </button>
        </div>
        <div
            v-else-if="!isLive"
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-3 text-xs text-cafien-muted"
        >
            <p>
                <strong class="font-semibold text-cafien-espresso">
                    {{ summary.status === 'stale' ? 'Data okupansi sementara kedaluwarsa.' : 'Kamera monitoring belum aktif.' }}
                </strong>
                Denah meja ditampilkan jujur tanpa status terisi/kosong palsu. Klik <em>Pratinjau Warna (Demo)</em> untuk melihat simulasi sketsa merah/hijau.
            </p>
        </div>

        <!-- Primary Focal Point: Architectural Floor Plan (Left 8) + Selected Table Inspector (Right 4) -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left 8 Cols: Architectural Floor Blueprint -->
            <section
                aria-label="Sketsa denah meja coffee shop"
                class="rounded-2xl border-2 border-cafien-espresso/15 bg-cafien-offwhite p-4 sm:p-6 lg:col-span-8"
            >
                <!-- Compact Metrics + Visual Sketch Legend + Filters -->
                <div class="flex flex-col gap-4 border-b border-cafien-cream-deep pb-4">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-xl bg-cafien-cream/70 px-3.5 py-2.5 transition-colors duration-300">
                            <p class="text-[11px] font-semibold text-cafien-muted">Meja Aktif</p>
                            <p class="mt-0.5 text-xl font-bold tabular-nums text-cafien-espresso">{{ displayMetrics.totalActive ?? '-' }}</p>
                        </div>
                        <div class="rounded-xl border border-[#16A34A]/25 bg-[#ECFDF3]/80 px-3.5 py-2.5 transition-colors duration-300">
                            <p class="text-[11px] font-semibold text-[#166534]">Kosong (Hijau)</p>
                            <p class="mt-0.5 text-xl font-bold tabular-nums text-[#14532D]">{{ displayMetrics.available ?? '-' }}</p>
                        </div>
                        <div class="rounded-xl border border-[#D92D20]/25 bg-[#FEF3F2]/80 px-3.5 py-2.5 transition-colors duration-300">
                            <p class="text-[11px] font-semibold text-[#B42318]">Ada Orang (Merah)</p>
                            <p class="mt-0.5 text-xl font-bold tabular-nums text-[#7A271A]">{{ displayMetrics.occupied ?? '-' }}</p>
                        </div>
                        <div class="rounded-xl bg-cafien-cream/70 px-3.5 py-2.5 transition-colors duration-300">
                            <p class="text-[11px] font-semibold text-cafien-muted">Suasana</p>
                            <p class="mt-0.5 text-sm font-bold tabular-nums text-cafien-espresso">
                                {{ displayMetrics.crowdLabel }}
                                <span v-if="displayMetrics.percentage !== null" class="font-medium text-cafien-muted">
                                    ({{ displayMetrics.percentage }}%)
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- Miniature Table Sketch Legend + Filter Controls -->
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <!-- Miniature Sketch Legend -->
                        <div class="flex flex-wrap items-center gap-3.5 text-xs font-medium text-cafien-ink">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-5 w-6 shrink-0" viewBox="0 0 36 28" aria-hidden="true">
                                    <rect x="3" y="9" width="5" height="10" rx="2" fill="#A6F4C5" stroke="#166534" stroke-width="1.5" />
                                    <rect x="28" y="9" width="5" height="10" rx="2" fill="#A6F4C5" stroke="#166534" stroke-width="1.5" />
                                    <rect x="10" y="6" width="16" height="16" rx="5" fill="#D1FADF" stroke="#166534" stroke-width="1.7" />
                                </svg>
                                <span>Kosong (Hijau)</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-5 w-6 shrink-0" viewBox="0 0 36 28" aria-hidden="true">
                                    <rect x="3" y="9" width="5" height="10" rx="2" fill="#FDA29B" stroke="#B42318" stroke-width="1.5" />
                                    <rect x="28" y="9" width="5" height="10" rx="2" fill="#FDA29B" stroke="#B42318" stroke-width="1.5" />
                                    <rect x="10" y="6" width="16" height="16" rx="5" fill="#FECDCA" stroke="#B42318" stroke-width="1.7" />
                                    <circle cx="5.5" cy="14" r="2.6" fill="#912018" />
                                </svg>
                                <span>Ada Orang (Merah)</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-5 w-6 shrink-0" viewBox="0 0 36 28" aria-hidden="true">
                                    <rect x="10" y="6" width="16" height="16" rx="5" fill="#E2E8F0" stroke="#64748B" stroke-width="1.5" stroke-dasharray="3 2" />
                                </svg>
                                <span>Offline</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-5 w-6 shrink-0" viewBox="0 0 36 28" aria-hidden="true">
                                    <rect x="10" y="6" width="16" height="16" rx="5" fill="#FDE68A" stroke="#B45309" stroke-width="1.5" />
                                    <line x1="12" y1="20" x2="24" y2="8" stroke="#B45309" stroke-width="1.5" />
                                </svg>
                                <span>Maintenance</span>
                            </span>
                        </div>

                        <!-- Area & Status Filters -->
                        <div class="flex flex-wrap items-center gap-2">
                            <select
                                v-model="selectedArea"
                                aria-label="Filter area ruangan"
                                class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-brand-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                            >
                                <option value="all">Semua Area</option>
                                <option v-for="area in areaOptions" :key="area" :value="area">{{ area }}</option>
                            </select>

                            <select
                                v-model="statusFilter"
                                aria-label="Filter status meja"
                                class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-brand-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                            >
                                <option value="all">Semua Status</option>
                                <option value="available">Hanya Kosong</option>
                                <option value="occupied">Hanya Terisi</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Architectural Floor Plan Canvas -->
                <div class="mt-5 rounded-xl border border-cafien-espresso/20 bg-cafien-cream/45 p-4 sm:p-5">
                    <!-- Architectural Reference Bar (Espresso Bar & Entrance Indicator) -->
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b-2 border-dashed border-cafien-espresso/20 pb-3.5">
                        <div class="inline-flex items-center gap-2.5 rounded-lg border border-cafien-espresso/25 bg-cafien-espresso px-3.5 py-1.5 text-xs font-semibold text-cafien-offwhite">
                            <span>Espresso &amp; Slow Bar Counter</span>
                        </div>
                        <div class="inline-flex items-center gap-2 text-[11px] font-semibold text-cafien-muted">
                            <span class="h-2.5 w-6 rounded-sm border border-cafien-espresso/30 bg-cafien-offwhite" aria-hidden="true" />
                            <span>Pintu Masuk &amp; Jendela Depan</span>
                        </div>
                    </div>

                    <!-- Floor Zones with Bespoke Top-Down SVG Table Sketches -->
                    <div v-if="groupedZones.length > 0" class="space-y-6">
                        <div
                            v-for="zone in groupedZones"
                            :key="zone.area"
                            class="space-y-3"
                        >
                            <div class="flex items-center justify-between">
                                <h2 class="text-xs font-bold uppercase tracking-wider text-cafien-roast">
                                    Zona {{ zone.area }}
                                </h2>
                                <span class="text-[11px] font-medium text-cafien-muted">
                                    {{ zone.tables.length }} meja
                                </span>
                            </div>

                            <TransitionGroup
                                name="cafien-grid"
                                tag="div"
                                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-3"
                            >
                                <button
                                    v-for="table in zone.tables"
                                    :key="table.id"
                                    type="button"
                                    :aria-pressed="selectedTable?.id === table.id"
                                    :aria-label="`Meja ${table.table_number}, ${table.capacity} kursi, area ${table.location}, status ${statusPalette(table.visualStatus).label}`"
                                    class="group relative flex flex-col items-center rounded-xl border p-3.5 text-left transition-all duration-200 hover:-translate-y-0.5 hover:shadow-soft active:scale-[0.985] focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                    :class="
                                        selectedTable?.id === table.id
                                            ? statusPalette(table.visualStatus).selectedRing
                                            : statusPalette(table.visualStatus).cardRing
                                    "
                                    @click="selectedTableId = table.id"
                                >
                                    <!-- Top Tag Row -->
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <span class="text-sm font-bold text-cafien-espresso">
                                            {{ table.table_number }}
                                        </span>
                                        <span
                                            class="rounded-md px-2 py-0.5 text-[11px] font-bold transition-colors duration-300"
                                            :class="statusPalette(table.visualStatus).badgeBg"
                                        >
                                            {{ statusPalette(table.visualStatus).shortLabel }}
                                        </span>
                                    </div>

                                    <!-- Bespoke Architectural Top-Down SVG Table + Chair + Person Sketch -->
                                    <svg
                                        class="my-2.5 h-24 w-full max-w-[168px] transition-transform duration-300 ease-out group-hover:scale-[1.03] [&_circle]:transition-colors [&_circle]:duration-300 [&_path]:transition-colors [&_path]:duration-300 [&_rect]:transition-colors [&_rect]:duration-300"
                                        viewBox="0 0 180 112"
                                        role="img"
                                        :aria-label="`Sketsa meja ${table.table_number}`"
                                    >
                                        <!-- 2-Seat Round Bistro Table Sketch -->
                                        <template v-if="tableShapeType(table.capacity) === 'round-2'">
                                            <!-- Left Chair -->
                                            <path
                                                d="M 38 36 C 24 41, 24 71, 38 76 L 45 72 C 36 66, 36 46, 45 40 Z"
                                                :fill="statusPalette(table.visualStatus).chairFill"
                                                :stroke="statusPalette(table.visualStatus).stroke"
                                                stroke-width="2"
                                            />
                                            <!-- Right Chair -->
                                            <path
                                                d="M 142 36 C 156 41, 156 71, 142 76 L 135 72 C 144 66, 144 46, 135 40 Z"
                                                :fill="statusPalette(table.visualStatus).chairFill"
                                                :stroke="statusPalette(table.visualStatus).stroke"
                                                stroke-width="2"
                                            />
                                            <!-- Round Wooden Tabletop -->
                                            <circle
                                                cx="90"
                                                cy="56"
                                                r="31"
                                                :fill="statusPalette(table.visualStatus).tableFill"
                                                :stroke="statusPalette(table.visualStatus).stroke"
                                                stroke-width="2.5"
                                                :stroke-dasharray="table.visualStatus === 'unknown' ? '6 4' : undefined"
                                            />
                                            <!-- Inner Rim Architectural Detail -->
                                            <circle
                                                cx="90"
                                                cy="56"
                                                r="24"
                                                fill="none"
                                                :stroke="statusPalette(table.visualStatus).stroke"
                                                stroke-opacity="0.25"
                                                stroke-width="1.2"
                                            />
                                            <!-- Maintenance Diagonal Hatch -->
                                            <g v-if="table.visualStatus === 'maintenance'" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="2" stroke-opacity="0.65">
                                                <line x1="70" y1="74" x2="108" y2="36" />
                                                <line x1="78" y1="80" x2="114" y2="44" />
                                            </g>
                                            <!-- Occupied Top-Down Seated Person Silhouette -->
                                            <g v-if="table.visualStatus === 'occupied'" :fill="statusPalette(table.visualStatus).personFill">
                                                <path d="M 35 44 C 46 44, 52 49, 52 56 C 52 63, 46 68, 35 68 Z" opacity="0.85" />
                                                <circle cx="44" cy="56" r="7.5" />
                                                <!-- Coffee cup on table -->
                                                <circle cx="77" cy="56" r="4.5" fill="#FFFFFF" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.5" />
                                            </g>
                                        </template>

                                        <!-- 4-Seat Rectangular Walnut Table Sketch -->
                                        <template v-else-if="tableShapeType(table.capacity) === 'rect-4'">
                                            <!-- Top 2 Chairs -->
                                            <rect x="46" y="10" width="32" height="12" rx="6" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="2" />
                                            <rect x="102" y="10" width="32" height="12" rx="6" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="2" />
                                            <!-- Bottom 2 Chairs -->
                                            <rect x="46" y="90" width="32" height="12" rx="6" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="2" />
                                            <rect x="102" y="90" width="32" height="12" rx="6" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="2" />
                                            <!-- Rectangular Tabletop -->
                                            <rect
                                                x="34"
                                                y="28"
                                                width="112"
                                                height="56"
                                                rx="11"
                                                :fill="statusPalette(table.visualStatus).tableFill"
                                                :stroke="statusPalette(table.visualStatus).stroke"
                                                stroke-width="2.5"
                                                :stroke-dasharray="table.visualStatus === 'unknown' ? '6 4' : undefined"
                                            />
                                            <rect
                                                x="41"
                                                y="34"
                                                width="98"
                                                height="44"
                                                rx="7"
                                                fill="none"
                                                :stroke="statusPalette(table.visualStatus).stroke"
                                                stroke-opacity="0.22"
                                                stroke-width="1.2"
                                            />
                                            <!-- Maintenance Hatch -->
                                            <g v-if="table.visualStatus === 'maintenance'" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="2" stroke-opacity="0.65">
                                                <line x1="56" y1="78" x2="96" y2="34" />
                                                <line x1="84" y1="78" x2="124" y2="34" />
                                            </g>
                                            <!-- Occupied Seated Silhouettes (2 patrons) -->
                                            <g v-if="table.visualStatus === 'occupied'" :fill="statusPalette(table.visualStatus).personFill">
                                                <ellipse cx="62" cy="24" rx="13" ry="6.5" opacity="0.82" />
                                                <circle cx="62" cy="18" r="6.8" />
                                                <ellipse cx="118" cy="88" rx="13" ry="6.5" opacity="0.82" />
                                                <circle cx="118" cy="94" r="6.8" />
                                                <!-- Cups on table -->
                                                <circle cx="66" cy="46" r="4" fill="#FFFFFF" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.5" />
                                                <circle cx="114" cy="66" r="4" fill="#FFFFFF" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.5" />
                                            </g>
                                        </template>

                                        <!-- 6+ Seat Communal Table Sketch -->
                                        <template v-else>
                                            <!-- Top 3 Chairs -->
                                            <rect x="26" y="10" width="28" height="11" rx="5.5" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.8" />
                                            <rect x="76" y="10" width="28" height="11" rx="5.5" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.8" />
                                            <rect x="126" y="10" width="28" height="11" rx="5.5" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.8" />
                                            <!-- Bottom 3 Chairs -->
                                            <rect x="26" y="91" width="28" height="11" rx="5.5" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.8" />
                                            <rect x="76" y="91" width="28" height="11" rx="5.5" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.8" />
                                            <rect x="126" y="91" width="28" height="11" rx="5.5" :fill="statusPalette(table.visualStatus).chairFill" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="1.8" />
                                            <!-- Communal Long Tabletop -->
                                            <rect
                                                x="16"
                                                y="27"
                                                width="148"
                                                height="58"
                                                rx="10"
                                                :fill="statusPalette(table.visualStatus).tableFill"
                                                :stroke="statusPalette(table.visualStatus).stroke"
                                                stroke-width="2.5"
                                                :stroke-dasharray="table.visualStatus === 'unknown' ? '6 4' : undefined"
                                            />
                                            <line
                                                x1="28"
                                                y1="56"
                                                x2="152"
                                                y2="56"
                                                :stroke="statusPalette(table.visualStatus).stroke"
                                                stroke-opacity="0.18"
                                                stroke-width="1.2"
                                            />
                                            <!-- Maintenance Hatch -->
                                            <g v-if="table.visualStatus === 'maintenance'" :stroke="statusPalette(table.visualStatus).stroke" stroke-width="2" stroke-opacity="0.65">
                                                <line x1="48" y1="80" x2="88" y2="32" />
                                                <line x1="92" y1="80" x2="132" y2="32" />
                                            </g>
                                            <!-- Occupied Seated Silhouettes -->
                                            <g v-if="table.visualStatus === 'occupied'" :fill="statusPalette(table.visualStatus).personFill">
                                                <ellipse cx="40" cy="23" rx="12" ry="6" opacity="0.82" />
                                                <circle cx="40" cy="17" r="6.2" />
                                                <ellipse cx="90" cy="89" rx="12" ry="6" opacity="0.82" />
                                                <circle cx="90" cy="95" r="6.2" />
                                                <ellipse cx="140" cy="23" rx="12" ry="6" opacity="0.82" />
                                                <circle cx="140" cy="17" r="6.2" />
                                            </g>
                                        </template>

                                        <!-- Centered Table Code Watermark on Tabletop -->
                                        <text
                                            x="90"
                                            y="61"
                                            text-anchor="middle"
                                            :fill="statusPalette(table.visualStatus).stroke"
                                            font-size="14"
                                            font-weight="700"
                                        >
                                            {{ table.table_number }}
                                        </text>
                                    </svg>

                                    <!-- Footer Metadata Row -->
                                    <div class="flex w-full items-center justify-between gap-2 text-[11px] text-cafien-muted">
                                        <span class="inline-flex items-center gap-1 font-medium">
                                            <Users class="h-3.5 w-3.5" aria-hidden="true" />
                                            {{ table.capacity }} kursi
                                        </span>
                                        <span
                                            v-if="table.has_active_reservation"
                                            class="font-semibold text-cafien-caramel-dark"
                                        >
                                            Ada reservasi
                                        </span>
                                        <span v-else class="font-medium">
                                            {{ statusPalette(table.visualStatus).label }}
                                        </span>
                                    </div>
                                </button>
                            </TransitionGroup>
                        </div>
                    </div>

                    <div v-else class="py-12 text-center">
                        <Armchair class="mx-auto h-8 w-8 text-cafien-muted" aria-hidden="true" />
                        <p class="mt-3 text-sm font-semibold text-cafien-espresso">
                            Tidak ada meja yang cocok dengan filter ini
                        </p>
                        <button
                            v-if="selectedArea !== 'all' || statusFilter !== 'all'"
                            type="button"
                            class="mt-3 rounded-lg border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-xs font-semibold text-cafien-espresso hover:bg-cafien-cream"
                            @click="selectedArea = 'all'; statusFilter = 'all'"
                        >
                            Reset Filter
                        </button>
                    </div>
                </div>
            </section>

            <!-- Right 4 Cols: Real-Time Privacy-Blurred Video + Selected Table Detail -->
            <aside aria-label="Live video ruangan dan detail meja terpilih" class="space-y-4 lg:col-span-4">
                <!-- Real-Time Anonymized Room Video Feed -->
                <section
                    v-if="liveVideo.enabled"
                    aria-label="Live kamera ruangan real-time"
                    class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite"
                >
                    <div class="flex items-center justify-between gap-2 border-b border-cafien-cream-deep px-4 py-3">
                        <div class="flex min-w-0 items-center gap-2">
                            <Video class="h-4 w-4 shrink-0 text-cafien-caramel-dark" aria-hidden="true" />
                            <div class="min-w-0">
                                <h2 class="truncate text-sm font-bold text-cafien-espresso">
                                    Live Video Ruangan
                                </h2>
                                <p class="truncate text-[11px] text-cafien-muted">
                                    {{
                                        canStreamLiveVideo
                                            ? !videoStarted
                                                ? `${liveVideo.camera_name || 'Kamera Utama'} · Siap diputar sesuai permintaan`
                                                : `${liveVideo.camera_name || 'Kamera Utama'} · ${videoUpdatedAt ? `Update ${videoUpdatedAt}` : 'Menyambungkan...'}`
                                            : 'Menunggu kamera monitoring aktif'
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1.5">
                            <button
                                v-if="canStreamLiveVideo && showLiveVideo && videoStarted"
                                type="button"
                                :aria-pressed="!videoPlaying"
                                :aria-label="videoPlaying ? 'Jeda live video' : 'Putar live video'"
                                class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-cafien-cream-deep bg-cafien-offwhite text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                @click="toggleVideoPlayback"
                            >
                                <Pause v-if="videoPlaying" class="h-4 w-4" aria-hidden="true" />
                                <Play v-else class="h-4 w-4" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                :aria-expanded="showLiveVideo"
                                class="min-h-[44px] rounded-lg border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-xs font-semibold text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                @click="showLiveVideo = !showLiveVideo"
                            >
                                {{ showLiveVideo ? 'Sembunyikan' : 'Tampilkan' }}
                            </button>
                        </div>
                    </div>

                    <Transition name="cafien-drawer">
                        <div v-if="showLiveVideo" class="p-3.5">
                        <div class="relative aspect-video w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-900">
                            <!-- On-Demand Start Screen (keeps page fast & light when many visitors browse simultaneously) -->
                            <div
                                v-if="canStreamLiveVideo && !videoStarted"
                                class="flex h-full w-full flex-col items-center justify-center gap-3 px-5 text-center text-slate-100"
                            >
                                <div class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600/25 px-2.5 py-1 text-[11px] font-semibold text-brand-200">
                                    <span class="h-2 w-2 rounded-full bg-brand-400" aria-hidden="true" />
                                    <span>Kamera Online</span>
                                </div>
                                <p class="max-w-xs text-xs leading-relaxed text-slate-200">
                                    Klik tombol di bawah untuk memverifikasi kondisi meja secara langsung melalui kamera ruangan (wajah ter-blur otomatis).
                                </p>
                                <button
                                    type="button"
                                    class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-brand-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                                    @click="startLiveVideo"
                                >
                                    <Play class="h-4 w-4" aria-hidden="true" />
                                    <span>Tonton Live Kamera</span>
                                </button>
                            </div>

                            <!-- Live Anonymized Frame -->
                            <img
                                v-else-if="canStreamLiveVideo && activeVideoFrameSrc"
                                :src="activeVideoFrameSrc"
                                :alt="`Tampilan langsung ruangan ${liveVideo.camera_name || 'Cafien'} dengan privasi blur`"
                                width="640"
                                height="360"
                                class="h-full w-full object-cover"
                            />

                            <!-- Loading State -->
                            <div
                                v-else-if="canStreamLiveVideo && videoLoading"
                                class="flex h-full w-full flex-col items-center justify-center gap-2 px-4 text-center text-slate-100"
                            >
                                <RefreshCw class="h-5 w-5 animate-spin text-brand-400" aria-hidden="true" />
                                <p class="text-xs font-medium">Memuat frame live ruangan...</p>
                            </div>

                            <!-- Error State -->
                            <div
                                v-else-if="canStreamLiveVideo && videoError"
                                role="alert"
                                class="flex h-full w-full flex-col items-center justify-center gap-2 px-4 text-center text-slate-100"
                            >
                                <AlertTriangle class="h-5 w-5 text-amber-400" aria-hidden="true" />
                                <p class="text-xs font-semibold">Frame live gagal dimuat</p>
                                <button
                                    type="button"
                                    class="min-h-[44px] rounded-xl bg-brand-700 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
                                    @click="loadNextVideoFrame"
                                >
                                    Muat Ulang Video
                                </button>
                            </div>

                            <!-- Honest Offline State -->
                            <div
                                v-else
                                class="flex h-full w-full flex-col items-center justify-center gap-2 px-5 text-center text-slate-200"
                            >
                                <VideoOff class="h-6 w-6 text-slate-400" aria-hidden="true" />
                                <p class="text-xs font-semibold text-white">
                                    Video live belum aktif
                                </p>
                                <p class="max-w-xs text-[11px] leading-relaxed text-slate-300">
                                    Tampilan video ruangan real-time akan tersedia di sini saat kamera monitoring Cafien sedang berjalan.
                                </p>
                            </div>

                            <!-- Status Overlay Badge (only when actually streaming) -->
                            <div
                                v-if="canStreamLiveVideo && activeVideoFrameSrc"
                                class="absolute left-2.5 top-2.5 inline-flex items-center gap-1.5 rounded-md bg-slate-900/90 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-white"
                            >
                                <span
                                    class="h-1.5 w-1.5 rounded-full"
                                    :class="videoPlaying && !videoPausedByTab ? 'bg-brand-400' : 'bg-amber-400'"
                                    aria-hidden="true"
                                />
                                <span>{{ videoPlaying && !videoPausedByTab ? 'Live' : 'Dijeda' }}</span>
                            </div>
                        </div>

                        <div class="mt-2.5 flex items-start gap-2 text-[11px] leading-relaxed text-cafien-muted">
                            <ShieldCheck class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#166534]" aria-hidden="true" />
                            <span>
                                Transparansi langsung dengan privasi terjaga: wajah pengunjung otomatis disamarkan (blur) sebelum ditampilkan, dan video jeda otomatis saat tab tidak aktif.
                            </span>
                        </div>
                        </div>
                    </Transition>
                </section>

                <Transition name="cafien-panel" mode="out-in">
                    <div
                        v-if="selectedTable"
                        :key="selectedTable.id"
                        class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5 sm:p-6"
                    >
                    <div class="flex items-start justify-between gap-3 border-b border-cafien-cream-deep pb-4">
                        <div>
                            <p class="text-xs font-semibold text-cafien-caramel-dark">Detail Meja Terpilih</p>
                            <h2 class="mt-1 font-display text-2xl font-semibold text-cafien-espresso">
                                Meja {{ selectedTable.table_number }}
                            </h2>
                            <p class="mt-0.5 text-xs text-cafien-muted">
                                Area {{ selectedTable.location }} · Kapasitas {{ selectedTable.capacity }} kursi
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-lg px-2.5 py-1 text-xs font-bold"
                            :class="statusPalette(selectedTable.visualStatus).badgeBg"
                        >
                            {{ statusPalette(selectedTable.visualStatus).label }}
                        </span>
                    </div>

                    <dl class="mt-4 space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-cafien-cream/65 px-3.5 py-2.5">
                            <dt class="font-medium text-cafien-muted">Status Okupansi</dt>
                            <dd class="font-bold text-cafien-espresso">
                                {{
                                    selectedTable.visualStatus === 'occupied'
                                        ? 'Sedang ada orang (Merah)'
                                        : selectedTable.visualStatus === 'available'
                                          ? 'Kosong / Tersedia (Hijau)'
                                          : selectedTable.visualStatus === 'maintenance'
                                            ? 'Sedang perbaikan'
                                            : 'Monitoring offline'
                                }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-cafien-cream/65 px-3.5 py-2.5">
                            <dt class="font-medium text-cafien-muted">Status Operasional</dt>
                            <dd class="font-semibold capitalize text-cafien-espresso">
                                {{ selectedTable.operational_status }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-cafien-cream/65 px-3.5 py-2.5">
                            <dt class="font-medium text-cafien-muted">Jadwal Reservasi Saat Ini</dt>
                            <dd
                                class="font-semibold"
                                :class="selectedTable.has_active_reservation ? 'text-cafien-caramel-dark' : 'text-cafien-muted'"
                            >
                                {{ selectedTable.has_active_reservation ? 'Terjadwal pada jam ini' : 'Tidak ada saat ini' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-cafien-cream/65 px-3.5 py-2.5">
                            <dt class="font-medium text-cafien-muted">Deteksi Terakhir</dt>
                            <dd class="font-medium text-cafien-ink">
                                {{ formatTimestamp(selectedTable.last_detected_at) }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 space-y-2.5 border-t border-slate-200 pt-4">
                        <Link
                            :href="route('public.reservation.index')"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2"
                        >
                            <CalendarClock class="h-4 w-4" aria-hidden="true" />
                            <span>Reservasi Meja Cafien</span>
                        </Link>
                        <p class="text-center text-[11px] leading-relaxed text-cafien-muted">
                            Okupansi denah menunjukkan kondisi walk-in saat ini. Reservasi menjamin kursi untuk jam pilihan Anda.
                        </p>
                    </div>
                    </div>
                </Transition>

                <!-- Privacy & Crowd Rules Card -->
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-espresso p-5 text-cafien-offwhite">
                    <h3 class="font-display text-base font-semibold">Privasi &amp; Standar Keramaian</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-cafien-cream/85">
                        {{
                            liveVideo.enabled
                                ? 'Cafien memproses keberadaan anonim di area meja tanpa pengenalan wajah. Video ruangan yang ditayangkan telah disamarkan (blur) secara otomatis.'
                                : 'Cafien hanya memproses keberadaan anonim di area meja tanpa pengenalan wajah dan tanpa menayangkan video kamera ke publik.'
                        }}
                    </p>
                    <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-cafien-offwhite/15 pt-3 text-center text-[11px]">
                        <div class="rounded-lg bg-cafien-offwhite/10 p-2">
                            <dt class="font-semibold text-[#A6F4C5]">Sepi</dt>
                            <dd class="mt-0.5 text-cafien-cream/90">0 - {{ occupancy.thresholds.quiet_max }}%</dd>
                        </div>
                        <div class="rounded-lg bg-cafien-offwhite/10 p-2">
                            <dt class="font-semibold text-[#FDE68A]">Normal</dt>
                            <dd class="mt-0.5 text-cafien-cream/90">{{ occupancy.thresholds.quiet_max + 1 }} - {{ occupancy.thresholds.normal_max }}%</dd>
                        </div>
                        <div class="rounded-lg bg-cafien-offwhite/10 p-2">
                            <dt class="font-semibold text-[#FDA29B]">Ramai</dt>
                            <dd class="mt-0.5 text-cafien-cream/90">&gt; {{ occupancy.thresholds.normal_max }}%</dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</template>
