<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Download,
    Loader2,
    Pencil,
    Plus,
    RotateCcw,
    Save,
    Trash2,
    Undo2,
    Upload,
    Video,
    X,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import type {
    CameraItem,
    CameraSourceType,
    NormalizedPoint,
    TableOptionItem,
    TableRegionItem,
} from '@/types';

const props = defineProps<{
    cameras: CameraItem[];
    selectedCameraId: number | null;
    regions: TableRegionItem[];
    tables: TableOptionItem[];
    coordinateSystem: {
        mode: string;
        range: [number, number];
        min_points: number;
        max_points: number;
    };
}>();

const selectedCamera = computed<CameraItem | null>(() => {
    if (!props.selectedCameraId) return props.cameras[0] ?? null;
    return props.cameras.find((c) => c.id === props.selectedCameraId) ?? props.cameras[0] ?? null;
});

const mappedTableIds = computed(() => new Set(props.regions.map((r) => r.table_id)));

const unmappedActiveTablesCount = computed(() => {
    return props.tables.filter((t) => t.operational_status === 'active' && !mappedTableIds.value.has(t.id)).length;
});

// Canvas & ROI Editor State
type EditorMode = 'idle' | 'draw' | 'edit';
const editorMode = ref<EditorMode>('idle');
const activeRegionId = ref<number | null>(null);
const draftPoints = ref<NormalizedPoint[]>([]);
const hoverPoint = ref<NormalizedPoint | null>(null);
const draggingVertexIndex = ref<number | null>(null);
const svgRef = ref<SVGSVGElement | null>(null);

// Preview Image Load State
const previewLoading = ref(false);
const previewError = ref(false);
const previewCacheBust = ref(0);

const previewSrc = computed(() => {
    if (!selectedCamera.value?.preview_url) return null;
    if (previewCacheBust.value === 0) return selectedCamera.value.preview_url;
    const sep = selectedCamera.value.preview_url.includes('?') ? '&' : '?';
    return `${selectedCamera.value.preview_url}${sep}retry=${previewCacheBust.value}`;
});

const canvasAspectStyle = computed(() => {
    const w = selectedCamera.value?.frame_width;
    const h = selectedCamera.value?.frame_height;
    if (w && h && w > 0 && h > 0) {
        return { aspectRatio: `${w} / ${h}` };
    }
    return { aspectRatio: '16 / 9' };
});

watch(
    () => selectedCamera.value?.preview_url,
    (nextUrl) => {
        previewError.value = false;
        previewLoading.value = Boolean(nextUrl);
    },
    { immediate: true }
);

const retryPreviewLoad = () => {
    previewError.value = false;
    previewLoading.value = true;
    previewCacheBust.value += 1;
};

// Region Form
const regionForm = useForm<{
    table_id: number | '';
    label: string;
    is_active: boolean;
    polygon_points: NormalizedPoint[];
}>({
    table_id: '',
    label: '',
    is_active: true,
    polygon_points: [],
});

// Camera Create/Edit Modal State
const cameraModalOpen = ref(false);
const editingCamera = ref<CameraItem | null>(null);
const deletingCamera = ref<CameraItem | null>(null);
const deletingRegion = ref<TableRegionItem | null>(null);
const deleteBusy = ref(false);

const cameraForm = useForm<{
    name: string;
    source_type: CameraSourceType;
    source_path: string;
    is_active: boolean;
    preview_image: File | null;
}>({
    name: '',
    source_type: 'video_file',
    source_path: '../dataset/video-simulation/sample.mp4',
    is_active: true,
    preview_image: null,
});

// Dedicated Calibration Frame Upload Form
const previewInputRef = ref<HTMLInputElement | null>(null);
const previewUploadForm = useForm<{
    preview_image: File | null;
}>({
    preview_image: null,
});

const selectableTables = computed(() => {
    return props.tables.map((t) => {
        const alreadyMapped = mappedTableIds.value.has(t.id);
        const isCurrentEditTarget =
            editorMode.value === 'edit' &&
            activeRegionId.value !== null &&
            props.regions.find((r) => r.id === activeRegionId.value)?.table_id === t.id;
        return {
            ...t,
            disabled: alreadyMapped && !isCurrentEditTarget,
        };
    });
});

// Geometry helpers (normalized 0..1)
const clamp01 = (v: number): number => Math.round(Math.max(0, Math.min(1, v)) * 10000) / 10000;

const computeNormalizedArea = (points: NormalizedPoint[]): number => {
    if (points.length < 3) return 0;
    let sum = 0;
    for (let i = 0; i < points.length; i++) {
        const next = (i + 1) % points.length;
        sum += points[i].x * points[next].y - points[next].x * points[i].y;
    }
    return Math.abs(sum) / 2;
};

const draftArea = computed(() => computeNormalizedArea(draftPoints.value));

const draftValidationIssue = computed<string | null>(() => {
    if (editorMode.value === 'idle') return null;
    if (draftPoints.value.length < props.coordinateSystem.min_points) {
        return `Place at least ${props.coordinateSystem.min_points} vertices on the frame (${draftPoints.value.length}/${props.coordinateSystem.min_points}).`;
    }
    if (draftArea.value < 0.0005) {
        return 'Polygon area is too small or collinear. Spread points to enclose the table.';
    }
    if (!regionForm.table_id) {
        return 'Select which table this ROI maps to.';
    }
    return null;
});

const toSvgPointsAttr = (points: NormalizedPoint[]): string => {
    return points.map((p) => `${(p.x * 1000).toFixed(2)},${(p.y * 1000).toFixed(2)}`).join(' ');
};

const polygonCentroid = (points: NormalizedPoint[]): { x: number; y: number } => {
    if (points.length === 0) return { x: 500, y: 500 };
    const total = points.reduce(
        (acc, p) => ({ x: acc.x + p.x, y: acc.y + p.y }),
        { x: 0, y: 0 }
    );
    return {
        x: (total.x / points.length) * 1000,
        y: (total.y / points.length) * 1000,
    };
};

const getNormalizedPointFromPointer = (event: PointerEvent): NormalizedPoint | null => {
    if (!svgRef.value) return null;
    const rect = svgRef.value.getBoundingClientRect();
    if (rect.width <= 0 || rect.height <= 0) return null;
    const x = clamp01((event.clientX - rect.left) / rect.width);
    const y = clamp01((event.clientY - rect.top) / rect.height);
    return { x, y };
};

// Camera Navigation & CRUD
const switchCamera = (cameraId: number) => {
    cancelEditor();
    router.get(route('manage.cameras.index'), { camera_id: cameraId }, { preserveScroll: true });
};

const openCreateCamera = () => {
    editingCamera.value = null;
    cameraForm.reset();
    cameraForm.clearErrors();
    cameraForm.source_type = 'video_file';
    cameraForm.source_path = '../dataset/video-simulation/sample.mp4';
    cameraForm.is_active = true;
    cameraModalOpen.value = true;
};

const openEditCamera = (camera: CameraItem) => {
    editingCamera.value = camera;
    cameraForm.clearErrors();
    cameraForm.name = camera.name;
    cameraForm.source_type = camera.source_type;
    cameraForm.source_path = camera.source_path_masked;
    cameraForm.is_active = camera.is_active;
    cameraForm.preview_image = null;
    cameraModalOpen.value = true;
};

const submitCameraForm = () => {
    if (cameraForm.processing) return;
    if (editingCamera.value) {
        cameraForm
            .transform((data) => ({
                ...data,
                _method: 'put',
            }))
            .post(route('manage.cameras.update', editingCamera.value.id), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    cameraModalOpen.value = false;
                },
            });
    } else {
        cameraForm
            .transform((data) => data)
            .post(route('manage.cameras.store'), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    cameraModalOpen.value = false;
                },
            });
    }
};

const onCameraModalFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    cameraForm.preview_image = input.files?.[0] ?? null;
};

const triggerPreviewUpload = () => {
    previewInputRef.value?.click();
};

const onDirectPreviewUpload = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file || !selectedCamera.value) return;

    previewUploadForm.preview_image = file;
    previewUploadForm.post(route('manage.cameras.preview.upload', selectedCamera.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            previewUploadForm.reset();
            if (previewInputRef.value) previewInputRef.value.value = '';
        },
    });
};

const confirmDeleteCamera = () => {
    if (!deletingCamera.value || deleteBusy.value) return;
    deleteBusy.value = true;
    router.delete(route('manage.cameras.destroy', deletingCamera.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleteBusy.value = false;
            deletingCamera.value = null;
        },
    });
};

// ROI Drawing & Editing Actions
const startDrawRoi = () => {
    if (!selectedCamera.value?.has_preview) return;
    editorMode.value = 'draw';
    activeRegionId.value = null;
    draftPoints.value = [];
    hoverPoint.value = null;
    regionForm.clearErrors();
    const firstUnmapped = selectableTables.value.find((t) => !t.disabled && t.operational_status === 'active')
        ?? selectableTables.value.find((t) => !t.disabled);
    regionForm.table_id = firstUnmapped ? firstUnmapped.id : '';
    regionForm.label = '';
    regionForm.is_active = true;
};

const startEditRoi = (region: TableRegionItem) => {
    editorMode.value = 'edit';
    activeRegionId.value = region.id;
    draftPoints.value = region.polygon_points.map((p) => ({ x: p.x, y: p.y }));
    hoverPoint.value = null;
    regionForm.clearErrors();
    regionForm.table_id = region.table_id;
    regionForm.label = region.label ?? '';
    regionForm.is_active = region.is_active;
};

const cancelEditor = () => {
    editorMode.value = 'idle';
    activeRegionId.value = null;
    draftPoints.value = [];
    hoverPoint.value = null;
    draggingVertexIndex.value = null;
    regionForm.clearErrors();
};

const undoVertex = () => {
    if (draftPoints.value.length > 0) {
        draftPoints.value = draftPoints.value.slice(0, -1);
    }
};

const clearDraftPoints = () => {
    draftPoints.value = [];
};

const addDefaultKeyboardPolygon = () => {
    if (editorMode.value === 'idle') return;
    // Centered starter rectangle for keyboard-only users to refine via numeric inputs
    draftPoints.value = [
        { x: 0.35, y: 0.35 },
        { x: 0.65, y: 0.35 },
        { x: 0.65, y: 0.65 },
        { x: 0.35, y: 0.65 },
    ];
};

const updateVertexCoordinate = (index: number, axis: 'x' | 'y', raw: string) => {
    const num = Number.parseFloat(raw);
    if (Number.isNaN(num)) return;
    const next = [...draftPoints.value];
    next[index] = {
        ...next[index],
        [axis]: clamp01(num),
    };
    draftPoints.value = next;
};

const removeVertex = (index: number) => {
    if (draftPoints.value.length <= 1) {
        draftPoints.value = [];
        return;
    }
    draftPoints.value = draftPoints.value.filter((_, idx) => idx !== index);
};

const onCanvasPointerDown = (event: PointerEvent) => {
    if (editorMode.value !== 'draw') return;
    if (draftPoints.value.length >= props.coordinateSystem.max_points) return;
    const pt = getNormalizedPointFromPointer(event);
    if (!pt) return;
    draftPoints.value = [...draftPoints.value, pt];
};

const onCanvasPointerMove = (event: PointerEvent) => {
    const pt = getNormalizedPointFromPointer(event);
    if (!pt) return;

    if (draggingVertexIndex.value !== null) {
        const next = [...draftPoints.value];
        next[draggingVertexIndex.value] = pt;
        draftPoints.value = next;
        return;
    }

    if (editorMode.value === 'draw') {
        hoverPoint.value = pt;
    }
};

const onCanvasPointerLeave = () => {
    hoverPoint.value = null;
    draggingVertexIndex.value = null;
};

const onCanvasPointerUp = () => {
    draggingVertexIndex.value = null;
};

const startDragVertex = (index: number, event: PointerEvent) => {
    event.stopPropagation();
    draggingVertexIndex.value = index;
};

const submitRegionForm = () => {
    if (!selectedCamera.value || regionForm.processing || draftValidationIssue.value) return;

    regionForm.polygon_points = draftPoints.value.map((p) => ({
        x: clamp01(p.x),
        y: clamp01(p.y),
    }));

    if (editorMode.value === 'edit' && activeRegionId.value !== null) {
        regionForm.put(route('manage.regions.update', activeRegionId.value), {
            preserveScroll: true,
            onSuccess: () => {
                cancelEditor();
            },
        });
    } else {
        regionForm.post(route('manage.cameras.regions.store', selectedCamera.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                cancelEditor();
            },
        });
    }
};

const confirmDeleteRegion = () => {
    if (!deletingRegion.value || deleteBusy.value) return;
    deleteBusy.value = true;
    const targetId = deletingRegion.value.id;
    router.delete(route('manage.regions.destroy', targetId), {
        preserveScroll: true,
        onFinish: () => {
            deleteBusy.value = false;
            deletingRegion.value = null;
            if (activeRegionId.value === targetId) {
                cancelEditor();
            }
        },
    });
};

const cameraStatusClass = (status: CameraItem['status']) => {
    if (status === 'online' || status === 'processing') {
        return 'border-cafien-success/30 bg-cafien-success-soft text-cafien-success';
    }
    if (status === 'error') {
        return 'border-cafien-danger/30 bg-cafien-danger-soft text-cafien-danger';
    }
    return 'border-cafien-cream-deep bg-cafien-cream text-cafien-muted';
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        if (cameraModalOpen.value && !cameraForm.processing) {
            cameraModalOpen.value = false;
            return;
        }
        if (editorMode.value !== 'idle' && !regionForm.processing) {
            cancelEditor();
        }
    }
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'z' && editorMode.value === 'draw') {
        event.preventDefault();
        undoVertex();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Head title="Cameras & ROI Calibration" />

    <AdminLayout title="Cameras & ROI Calibration" breadcrumb="Cameras & ROI">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Hidden Direct Calibration Frame Input -->
            <input
                ref="previewInputRef"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                aria-label="Upload calibration frame preview"
                @change="onDirectPreviewUpload"
            />

            <!-- Camera Control Strip -->
            <section
                aria-label="Camera source selection"
                class="flex flex-col gap-4 rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-wrap items-center gap-3">
                    <div class="min-w-[220px]">
                        <label for="camera-selector" class="block text-xs font-semibold text-cafien-muted">
                            Active Camera Source
                        </label>
                        <select
                            v-if="props.cameras.length > 0"
                            id="camera-selector"
                            :value="selectedCamera?.id"
                            class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm font-semibold text-cafien-espresso focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            @change="switchCamera(Number(($event.target as HTMLSelectElement).value))"
                        >
                            <option v-for="cam in props.cameras" :key="cam.id" :value="cam.id">
                                {{ cam.name }} ({{ cam.active_regions_count }}/{{ cam.regions_count }} ROIs)
                            </option>
                        </select>
                        <p v-else class="mt-1 text-sm font-medium text-cafien-muted">
                            No camera registered yet
                        </p>
                    </div>

                    <div v-if="selectedCamera" class="flex flex-wrap items-center gap-2 pt-4 sm:pt-5">
                        <span
                            class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-semibold capitalize"
                            :class="cameraStatusClass(selectedCamera.status)"
                        >
                            {{ selectedCamera.status }}
                        </span>
                        <span class="rounded-lg bg-cafien-cream px-2.5 py-1 text-xs font-medium text-cafien-roast">
                            {{ selectedCamera.source_type === 'video_file' ? 'Recorded Video' : 'RTSP Stream' }}
                        </span>
                        <span
                            v-if="selectedCamera.frame_width && selectedCamera.frame_height"
                            class="rounded-lg bg-cafien-cream px-2.5 py-1 text-xs font-medium text-cafien-muted"
                        >
                            {{ selectedCamera.frame_width }} x {{ selectedCamera.frame_height }} px
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="selectedCamera"
                        type="button"
                        :disabled="previewUploadForm.processing"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-50"
                        @click="triggerPreviewUpload"
                    >
                        <Loader2 v-if="previewUploadForm.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                        <Upload v-else class="h-4 w-4" aria-hidden="true" />
                        <span>{{ selectedCamera.has_preview ? 'Replace Frame' : 'Upload Frame' }}</span>
                    </button>

                    <button
                        v-if="selectedCamera"
                        type="button"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        @click="openEditCamera(selectedCamera)"
                    >
                        <Pencil class="h-4 w-4" aria-hidden="true" />
                        <span>Edit Camera</span>
                    </button>

                    <a
                        v-if="selectedCamera && props.regions.length > 0"
                        :href="route('manage.cameras.roi-export', selectedCamera.id)"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    >
                        <Download class="h-4 w-4" aria-hidden="true" />
                        <span>Export ROI JSON</span>
                    </a>

                    <button
                        type="button"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        @click="openCreateCamera"
                    >
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        <span>Add Camera</span>
                    </button>
                </div>
            </section>

            <!-- Upload Validation Error Banner -->
            <div
                v-if="previewUploadForm.errors.preview_image"
                role="alert"
                class="flex items-start gap-2.5 rounded-xl border border-cafien-danger/30 bg-cafien-danger-soft px-4 py-3 text-sm font-medium text-cafien-danger"
            >
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                <span>{{ previewUploadForm.errors.preview_image }}</span>
            </div>

            <!-- Empty State: No Cameras Registered -->
            <section
                v-if="!selectedCamera"
                class="rounded-2xl border border-dashed border-cafien-cream-deep bg-cafien-offwhite px-6 py-16 text-center"
            >
                <Video class="mx-auto h-9 w-9 text-cafien-muted" aria-hidden="true" />
                <h2 class="mt-4 text-lg font-bold text-cafien-espresso">No cameras configured yet</h2>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-cafien-muted">
                    Register a simulated CCTV video source and upload a real frame preview to map each coffee shop table to its normalized ROI polygon.
                </p>
                <button
                    type="button"
                    class="mt-6 inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-2.5 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    @click="openCreateCamera"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Register First Camera</span>
                </button>
            </section>

            <!-- Main Calibration Workspace (Focal Point: Interactive Canvas + Right Inspector) -->
            <div v-else class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Primary Focal Point: Interactive ROI Canvas -->
                <section
                    aria-label="ROI polygon calibration canvas"
                    class="space-y-4 lg:col-span-8"
                >
                    <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-cafien-cream-deep pb-4">
                            <div>
                                <h2 class="text-base font-bold text-cafien-espresso">
                                    ROI Calibration Frame: {{ selectedCamera.name }}
                                </h2>
                                <p class="mt-0.5 text-xs text-cafien-muted">
                                    Coordinates are stored normalized in range 0 to 1 so polygons remain aligned across display and OpenCV resolutions.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    v-if="editorMode === 'idle'"
                                    type="button"
                                    :disabled="!selectedCamera.has_preview || props.tables.length === 0"
                                    class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-caramel px-4 py-2 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-caramel-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-espresso disabled:opacity-50"
                                    @click="startDrawRoi"
                                >
                                    <Plus class="h-4 w-4" aria-hidden="true" />
                                    <span>Draw New ROI</span>
                                </button>

                                <template v-else>
                                    <button
                                        type="button"
                                        :disabled="draftPoints.length === 0"
                                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-xs font-semibold text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-45"
                                        @click="undoVertex"
                                    >
                                        <Undo2 class="h-4 w-4" aria-hidden="true" />
                                        <span>Undo Point</span>
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="draftPoints.length === 0"
                                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-xs font-semibold text-cafien-espresso transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-45"
                                        @click="clearDraftPoints"
                                    >
                                        <RotateCcw class="h-4 w-4" aria-hidden="true" />
                                        <span>Clear</span>
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-xs font-semibold text-cafien-muted transition hover:bg-cafien-cream hover:text-cafien-espresso focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                        @click="cancelEditor"
                                    >
                                        <X class="h-4 w-4" aria-hidden="true" />
                                        <span>Cancel</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Mode Guidance Strip -->
                        <div
                            v-if="editorMode !== 'idle'"
                            class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-cafien-caramel/35 bg-cafien-cream px-3.5 py-2.5 text-xs text-cafien-espresso"
                        >
                            <p v-if="editorMode === 'draw'" class="font-medium">
                                Drawing mode: click corners around the table on the frame ({{ draftPoints.length }}/{{ props.coordinateSystem.max_points }} vertices). Press Ctrl+Z to undo or Esc to cancel.
                            </p>
                            <p v-else class="font-medium">
                                Edit mode: drag any caramel vertex handle to reshape the polygon, or fine-tune coordinates in the inspector.
                            </p>
                            <button
                                v-if="draftPoints.length === 0"
                                type="button"
                                class="font-semibold text-cafien-caramel-dark underline underline-offset-2 hover:text-cafien-espresso focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                @click="addDefaultKeyboardPolygon"
                            >
                                Insert starter box (keyboard)
                            </button>
                        </div>

                        <!-- Canvas Area -->
                        <div class="mt-4">
                            <!-- Missing Preview Frame Honest Empty State -->
                            <div
                                v-if="!selectedCamera.has_preview"
                                class="flex min-h-[340px] flex-col items-center justify-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/55 px-6 py-12 text-center"
                            >
                                <Upload class="h-8 w-8 text-cafien-muted" aria-hidden="true" />
                                <h3 class="mt-3 text-sm font-bold text-cafien-espresso">
                                    Calibration frame preview required
                                </h3>
                                <p class="mt-1 max-w-md text-xs leading-relaxed text-cafien-muted">
                                    Upload a real frame image exported from this camera or simulation video (JPG, PNG, or WEBP, max 5 MB). ROI polygons are drawn directly over the real camera angle so coordinates match detection frames.
                                </p>
                                <button
                                    type="button"
                                    :disabled="previewUploadForm.processing"
                                    class="mt-5 inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2.5 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-50"
                                    @click="triggerPreviewUpload"
                                >
                                    <Upload class="h-4 w-4" aria-hidden="true" />
                                    <span>Upload Calibration Frame</span>
                                </button>
                            </div>

                            <!-- Preview Frame + Interactive SVG Overlay -->
                            <div
                                v-else
                                class="relative w-full overflow-hidden rounded-xl border border-cafien-cream-deep bg-cafien-espresso"
                                :style="canvasAspectStyle"
                            >
                                <!-- Loading Overlay -->
                                <div
                                    v-if="previewLoading"
                                    class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-2 bg-cafien-espresso/85 text-cafien-offwhite"
                                >
                                    <Loader2 class="h-6 w-6 animate-spin text-cafien-caramel" aria-hidden="true" />
                                    <span class="text-xs font-medium">Loading private calibration frame...</span>
                                </div>

                                <!-- Error Overlay -->
                                <div
                                    v-if="previewError"
                                    role="alert"
                                    class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-3 bg-cafien-espresso/95 px-6 text-center text-cafien-offwhite"
                                >
                                    <AlertTriangle class="h-6 w-6 text-cafien-caramel" aria-hidden="true" />
                                    <p class="text-sm font-semibold">Unable to load calibration frame preview</p>
                                    <p class="text-xs text-cafien-cream/80">
                                        Check your session or replace the frame image.
                                    </p>
                                    <button
                                        type="button"
                                        class="min-h-[44px] rounded-xl bg-cafien-caramel px-4 py-2 text-xs font-semibold text-cafien-offwhite hover:bg-cafien-caramel-dark"
                                        @click="retryPreviewLoad"
                                    >
                                        Retry Preview
                                    </button>
                                </div>

                                <img
                                    v-if="previewSrc"
                                    :src="previewSrc"
                                    :alt="`Calibration preview frame for ${selectedCamera.name}`"
                                    :width="selectedCamera.frame_width ?? 1280"
                                    :height="selectedCamera.frame_height ?? 720"
                                    class="block h-full w-full select-none object-fill"
                                    draggable="false"
                                    @load="previewLoading = false; previewError = false"
                                    @error="previewLoading = false; previewError = true"
                                />

                                <!-- Normalized 0..1000 SVG Coordinate Layer -->
                                <svg
                                    ref="svgRef"
                                    viewBox="0 0 1000 1000"
                                    preserveAspectRatio="none"
                                    class="absolute inset-0 z-10 h-full w-full touch-none select-none"
                                    :class="editorMode === 'draw' ? 'cursor-crosshair' : 'cursor-default'"
                                    @pointerdown="onCanvasPointerDown"
                                    @pointermove="onCanvasPointerMove"
                                    @pointerup="onCanvasPointerUp"
                                    @pointerleave="onCanvasPointerLeave"
                                >
                                    <!-- Saved Regions -->
                                    <g
                                        v-for="region in props.regions"
                                        v-show="!(editorMode === 'edit' && activeRegionId === region.id)"
                                        :key="region.id"
                                        class="cursor-pointer"
                                        @pointerdown.stop="editorMode === 'idle' && startEditRoi(region)"
                                    >
                                        <polygon
                                            :points="toSvgPointsAttr(region.polygon_points)"
                                            :fill="region.is_active ? 'rgba(59, 36, 24, 0.28)' : 'rgba(136, 121, 109, 0.22)'"
                                            :stroke="region.is_active ? '#F7F1E8' : '#CFC5BC'"
                                            stroke-width="3"
                                            :stroke-dasharray="region.is_active ? undefined : '10 6'"
                                            vector-effect="non-scaling-stroke"
                                        />
                                        <g
                                            :transform="`translate(${polygonCentroid(region.polygon_points).x}, ${polygonCentroid(region.polygon_points).y})`"
                                        >
                                            <rect
                                                x="-46"
                                                y="-18"
                                                width="92"
                                                height="36"
                                                rx="8"
                                                :fill="region.is_active ? '#3B2418' : '#5A3825'"
                                                fill-opacity="0.92"
                                            />
                                            <text
                                                x="0"
                                                y="6"
                                                text-anchor="middle"
                                                fill="#FFFCF7"
                                                font-size="22"
                                                font-weight="700"
                                            >
                                                {{ region.label || region.table?.table_number || `#${region.table_id}` }}
                                            </text>
                                        </g>
                                    </g>

                                    <!-- Active Draft / Editing Polygon -->
                                    <g v-if="editorMode !== 'idle' && draftPoints.length > 0">
                                        <polygon
                                            v-if="draftPoints.length >= 3"
                                            :points="toSvgPointsAttr(draftPoints)"
                                            fill="rgba(183, 121, 69, 0.32)"
                                            stroke="#B77945"
                                            stroke-width="3.5"
                                            vector-effect="non-scaling-stroke"
                                        />
                                        <polyline
                                            v-else
                                            :points="toSvgPointsAttr(draftPoints)"
                                            fill="none"
                                            stroke="#B77945"
                                            stroke-width="3.5"
                                            vector-effect="non-scaling-stroke"
                                        />

                                        <!-- Rubberband guide line during drawing -->
                                        <line
                                            v-if="editorMode === 'draw' && hoverPoint && draftPoints.length > 0"
                                            :x1="draftPoints[draftPoints.length - 1].x * 1000"
                                            :y1="draftPoints[draftPoints.length - 1].y * 1000"
                                            :x2="hoverPoint.x * 1000"
                                            :y2="hoverPoint.y * 1000"
                                            stroke="#FFFCF7"
                                            stroke-width="2"
                                            stroke-dasharray="6 6"
                                            vector-effect="non-scaling-stroke"
                                        />

                                        <!-- Draggable Vertex Handles -->
                                        <g
                                            v-for="(pt, idx) in draftPoints"
                                            :key="idx"
                                            class="cursor-grab active:cursor-grabbing"
                                            @pointerdown="startDragVertex(idx, $event)"
                                        >
                                            <circle
                                                :cx="pt.x * 1000"
                                                :cy="pt.y * 1000"
                                                r="11"
                                                fill="#B77945"
                                                stroke="#FFFCF7"
                                                stroke-width="3"
                                                vector-effect="non-scaling-stroke"
                                            />
                                        </g>
                                    </g>
                                </svg>
                            </div>
                        </div>

                        <!-- Source Metadata Footer (Admin-only, Masked RTSP) -->
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-cafien-cream-deep pt-3 text-xs text-cafien-muted">
                            <p class="truncate">
                                <span class="font-semibold text-cafien-ink">Source:</span>
                                {{ selectedCamera.source_path_masked }}
                            </p>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 font-semibold text-cafien-danger hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-danger"
                                @click="deletingCamera = selectedCamera"
                            >
                                <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Delete Camera</span>
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Side Inspector: ROI Form or Mapped Tables List -->
                <aside aria-label="ROI region inspector" class="space-y-4 lg:col-span-4">
                    <!-- Active Draw / Edit Inspector Form -->
                    <div
                        v-if="editorMode !== 'idle'"
                        class="rounded-2xl border border-cafien-caramel/45 bg-cafien-offwhite p-5"
                    >
                        <div class="flex items-center justify-between border-b border-cafien-cream-deep pb-3">
                            <h3 class="text-sm font-bold text-cafien-espresso">
                                {{ editorMode === 'edit' ? 'Edit Table ROI' : 'New Table ROI' }}
                            </h3>
                            <span class="rounded-lg bg-cafien-cream px-2 py-0.5 text-xs font-semibold text-cafien-roast">
                                {{ draftPoints.length }} pts
                            </span>
                        </div>

                        <form class="mt-4 space-y-4" @submit.prevent="submitRegionForm">
                            <div>
                                <label for="roi-table-select" class="block text-xs font-semibold text-cafien-ink">
                                    Mapped Table *
                                </label>
                                <select
                                    id="roi-table-select"
                                    v-model="regionForm.table_id"
                                    required
                                    class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm text-cafien-ink focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                >
                                    <option value="" disabled>Select a table...</option>
                                    <option
                                        v-for="table in selectableTables"
                                        :key="table.id"
                                        :value="table.id"
                                        :disabled="table.disabled"
                                    >
                                        {{ table.table_number }} ({{ table.capacity }} seats, {{ table.location }})
                                        {{ table.disabled ? ' - already mapped' : '' }}
                                    </option>
                                </select>
                                <p v-if="regionForm.errors.table_id" class="mt-1 text-xs text-cafien-danger">
                                    {{ regionForm.errors.table_id }}
                                </p>
                            </div>

                            <div>
                                <label for="roi-label-input" class="block text-xs font-semibold text-cafien-ink">
                                    Overlay Label (optional)
                                </label>
                                <input
                                    id="roi-label-input"
                                    v-model="regionForm.label"
                                    type="text"
                                    maxlength="80"
                                    placeholder="Defaults to table number"
                                    class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm text-cafien-ink focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                />
                                <p v-if="regionForm.errors.label" class="mt-1 text-xs text-cafien-danger">
                                    {{ regionForm.errors.label }}
                                </p>
                            </div>

                            <label class="flex items-center gap-2.5 text-sm font-medium text-cafien-ink">
                                <input
                                    v-model="regionForm.is_active"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-cafien-cream-deep text-cafien-espresso focus:ring-cafien-caramel"
                                />
                                <span>Active for occupancy detection</span>
                            </label>

                            <!-- Normalized Vertex Coordinates (Keyboard Editable) -->
                            <div class="space-y-2 border-t border-cafien-cream-deep pt-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-cafien-ink">Normalized Vertices (0 to 1)</span>
                                    <span class="text-cafien-muted">Area: {{ (draftArea * 100).toFixed(2) }}%</span>
                                </div>

                                <div
                                    v-if="draftPoints.length > 0"
                                    class="max-h-44 space-y-1.5 overflow-y-auto pr-1"
                                >
                                    <div
                                        v-for="(pt, idx) in draftPoints"
                                        :key="idx"
                                        class="flex items-center gap-2 rounded-lg bg-cafien-cream/60 px-2.5 py-1.5 text-xs"
                                    >
                                        <span class="w-6 font-semibold text-cafien-muted">P{{ idx + 1 }}</span>
                                        <label class="flex items-center gap-1">
                                            <span class="text-cafien-muted">X</span>
                                            <input
                                                :value="pt.x"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                max="1"
                                                :aria-label="`Vertex ${idx + 1} X coordinate`"
                                                class="w-16 rounded border border-cafien-cream-deep bg-cafien-offwhite px-1.5 py-1 text-xs text-cafien-ink"
                                                @change="updateVertexCoordinate(idx, 'x', ($event.target as HTMLInputElement).value)"
                                            />
                                        </label>
                                        <label class="flex items-center gap-1">
                                            <span class="text-cafien-muted">Y</span>
                                            <input
                                                :value="pt.y"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                max="1"
                                                :aria-label="`Vertex ${idx + 1} Y coordinate`"
                                                class="w-16 rounded border border-cafien-cream-deep bg-cafien-offwhite px-1.5 py-1 text-xs text-cafien-ink"
                                                @change="updateVertexCoordinate(idx, 'y', ($event.target as HTMLInputElement).value)"
                                            />
                                        </label>
                                        <button
                                            type="button"
                                            :aria-label="`Remove vertex ${idx + 1}`"
                                            class="ml-auto rounded p-1 text-cafien-muted hover:bg-cafien-cream hover:text-cafien-danger"
                                            @click="removeVertex(idx)"
                                        >
                                            <X class="h-3.5 w-3.5" aria-hidden="true" />
                                        </button>
                                    </div>
                                </div>
                                <p v-else class="text-xs text-cafien-muted">
                                    Click points on the frame to trace the table boundary.
                                </p>
                            </div>

                            <!-- Client & Server Polygon Validation Feedback -->
                            <div
                                v-if="draftValidationIssue || regionForm.errors.polygon_points"
                                role="alert"
                                class="rounded-xl border border-cafien-warning/35 bg-cafien-warning-soft px-3 py-2 text-xs font-medium text-cafien-warning"
                            >
                                {{ regionForm.errors.polygon_points || draftValidationIssue }}
                            </div>

                            <div class="flex items-center justify-end gap-2 border-t border-cafien-cream-deep pt-4">
                                <button
                                    type="button"
                                    class="min-h-[44px] rounded-xl border border-cafien-cream-deep px-3.5 py-2 text-sm font-semibold text-cafien-espresso hover:bg-cafien-cream"
                                    @click="cancelEditor"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="Boolean(draftValidationIssue) || regionForm.processing"
                                    class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast disabled:opacity-50"
                                >
                                    <Loader2 v-if="regionForm.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                                    <Save v-else class="h-4 w-4" aria-hidden="true" />
                                    <span>{{ editorMode === 'edit' ? 'Update ROI' : 'Save ROI' }}</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Mapped Table ROIs Directory -->
                    <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5">
                        <div class="flex items-center justify-between gap-2 border-b border-cafien-cream-deep pb-3">
                            <div>
                                <h3 class="text-sm font-bold text-cafien-espresso">Mapped Table Regions</h3>
                                <p class="text-xs text-cafien-muted">
                                    {{ props.regions.length }} mapped, {{ unmappedActiveTablesCount }} active tables unmapped
                                </p>
                            </div>
                        </div>

                        <ul v-if="props.regions.length > 0" class="mt-3 divide-y divide-cafien-cream-deep/70">
                            <li
                                v-for="region in props.regions"
                                :key="region.id"
                                class="flex items-center justify-between gap-3 py-3"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="truncate text-sm font-bold text-cafien-espresso">
                                            {{ region.table?.table_number || `Table #${region.table_id}` }}
                                        </p>
                                        <span
                                            class="rounded-md px-2 py-0.5 text-[11px] font-semibold"
                                            :class="
                                                region.is_active
                                                    ? 'bg-cafien-success-soft text-cafien-success'
                                                    : 'bg-cafien-cream text-cafien-muted'
                                            "
                                        >
                                            {{ region.is_active ? 'Active' : 'Paused' }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-cafien-muted">
                                        {{ region.table?.location || 'Unknown area' }} · {{ region.polygon_points.length }} vertices
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        :aria-label="`Edit ROI for ${region.table?.table_number ?? region.table_id}`"
                                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-cafien-roast transition hover:bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                        @click="startEditRoi(region)"
                                    >
                                        <Pencil class="h-4 w-4" aria-hidden="true" />
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`Delete ROI for ${region.table?.table_number ?? region.table_id}`"
                                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-cafien-danger transition hover:bg-cafien-danger-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-danger"
                                        @click="deletingRegion = region"
                                    >
                                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                                    </button>
                                </div>
                            </li>
                        </ul>

                        <div v-else class="py-8 text-center">
                            <p class="text-sm font-semibold text-cafien-espresso">No ROIs drawn for this camera</p>
                            <p class="mt-1 text-xs text-cafien-muted">
                                {{
                                    selectedCamera.has_preview
                                        ? 'Click "Draw New ROI" above the preview frame to map your first table.'
                                        : 'Upload a calibration frame first, then draw polygons around each table.'
                                }}
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

        <!-- Add / Edit Camera Modal -->
        <div
            v-if="cameraModalOpen"
            role="dialog"
            aria-modal="true"
            aria-labelledby="camera-modal-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                class="fixed inset-0 bg-cafien-espresso/60 backdrop-blur-[2px]"
                aria-hidden="true"
                @click="!cameraForm.processing && (cameraModalOpen = false)"
            />
            <div class="relative z-10 w-full max-w-lg rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-lg">
                <div class="flex items-center justify-between border-b border-cafien-cream-deep pb-4">
                    <h2 id="camera-modal-title" class="text-lg font-bold text-cafien-espresso">
                        {{ editingCamera ? 'Edit Camera Source' : 'Register Camera Source' }}
                    </h2>
                    <button
                        type="button"
                        aria-label="Close camera dialog"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-cafien-muted hover:bg-cafien-cream"
                        @click="cameraModalOpen = false"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="submitCameraForm">
                    <div>
                        <label for="cam-name" class="block text-xs font-semibold text-cafien-ink">
                            Camera Name *
                        </label>
                        <input
                            id="cam-name"
                            v-model="cameraForm.name"
                            type="text"
                            required
                            placeholder="e.g. Main Hall Overhead CCTV"
                            class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        />
                        <p v-if="cameraForm.errors.name" class="mt-1 text-xs text-cafien-danger">{{ cameraForm.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="cam-source-type" class="block text-xs font-semibold text-cafien-ink">
                                Source Type *
                            </label>
                            <select
                                id="cam-source-type"
                                v-model="cameraForm.source_type"
                                class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            >
                                <option value="video_file">Recorded Video File (Simulation)</option>
                                <option value="rtsp">RTSP Stream</option>
                            </select>
                            <p v-if="cameraForm.errors.source_type" class="mt-1 text-xs text-cafien-danger">
                                {{ cameraForm.errors.source_type }}
                            </p>
                        </div>

                        <div class="flex items-end pb-2">
                            <label class="flex items-center gap-2.5 text-sm font-medium text-cafien-ink">
                                <input
                                    v-model="cameraForm.is_active"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-cafien-cream-deep text-cafien-espresso focus:ring-cafien-caramel"
                                />
                                <span>Camera active</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="cam-source-path" class="block text-xs font-semibold text-cafien-ink">
                            {{ cameraForm.source_type === 'video_file' ? 'Simulation Video Path *' : 'RTSP URL *' }}
                        </label>
                        <input
                            id="cam-source-path"
                            v-model="cameraForm.source_path"
                            type="text"
                            required
                            :placeholder="
                                cameraForm.source_type === 'video_file'
                                    ? '../dataset/video-simulation/sample.mp4'
                                    : 'rtsp://camera-host:554/stream1'
                            "
                            class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        />
                        <p class="mt-1 text-[11px] text-cafien-muted">
                            Stored internally for the Python AI service only. Never exposed to public pages.
                        </p>
                        <p v-if="cameraForm.errors.source_path" class="mt-1 text-xs text-cafien-danger">
                            {{ cameraForm.errors.source_path }}
                        </p>
                    </div>

                    <div>
                        <label for="cam-preview-file" class="block text-xs font-semibold text-cafien-ink">
                            Calibration Preview Frame (optional, JPG/PNG/WEBP max 5 MB)
                        </label>
                        <input
                            id="cam-preview-file"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="mt-1 block w-full text-xs text-cafien-muted file:mr-3 file:rounded-lg file:border-0 file:bg-cafien-cream file:px-3 file:py-2 file:text-xs file:font-semibold file:text-cafien-espresso hover:file:bg-cafien-cream-deep"
                            @change="onCameraModalFileChange"
                        />
                        <p v-if="cameraForm.errors.preview_image" class="mt-1 text-xs text-cafien-danger">
                            {{ cameraForm.errors.preview_image }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-2.5 border-t border-cafien-cream-deep pt-4">
                        <button
                            type="button"
                            class="min-h-[44px] rounded-xl border border-cafien-cream-deep px-4 py-2 text-sm font-semibold text-cafien-espresso hover:bg-cafien-cream"
                            @click="cameraModalOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="cameraForm.processing"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast disabled:opacity-55"
                        >
                            <Loader2 v-if="cameraForm.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                            <span>{{ editingCamera ? 'Save Camera' : 'Register Camera' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <ConfirmModal
            :open="Boolean(deletingCamera)"
            title="Delete Camera"
            :message="`Delete camera ${deletingCamera?.name ?? ''} and all its ROI table mappings?`"
            confirm-label="Delete Camera"
            :processing="deleteBusy"
            @close="deletingCamera = null"
            @confirm="confirmDeleteCamera"
        />

        <ConfirmModal
            :open="Boolean(deletingRegion)"
            title="Remove Table ROI"
            :message="`Remove the ROI polygon mapped to ${deletingRegion?.table?.table_number ?? 'this table'}?`"
            confirm-label="Remove ROI"
            :processing="deleteBusy"
            @close="deletingRegion = null"
            @confirm="confirmDeleteRegion"
        />
    </AdminLayout>
</template>
