<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Armchair, CheckCircle2, Loader2, Pencil, Plus, Search, Trash2, Wrench, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import type { Paginated } from '@/types';

interface ManagedTable {
    id: number;
    table_number: string;
    capacity: number;
    location: string;
    operational_status: 'active' | 'inactive' | 'maintenance';
    description: string | null;
    occupancy_status: string;
    upcoming_reservations_count: number | null;
}

const props = defineProps<{
    tables: Paginated<ManagedTable>;
    summary: {
        total: number;
        active: number;
        maintenance: number;
        inactive: number;
    };
    filters: {
        search: string;
        status: string;
    };
    canManage: boolean;
}>();

const search = ref(props.filters.search);
const statusFilter = ref(props.filters.status);
const modalOpen = ref(false);
const editing = ref<ManagedTable | null>(null);
const deleting = ref<ManagedTable | null>(null);
const deletingBusy = ref(false);

const form = useForm({
    table_number: '',
    capacity: 2,
    location: 'Indoor Main',
    operational_status: 'active' as 'active' | 'inactive' | 'maintenance',
    description: '',
});

const applyFilters = () => {
    router.get(
        route('manage.tables.index'),
        {
            search: search.value.trim() || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.capacity = 2;
    form.location = 'Indoor Main';
    form.operational_status = 'active';
    modalOpen.value = true;
};

const openEdit = (table: ManagedTable) => {
    editing.value = table;
    form.clearErrors();
    form.table_number = table.table_number;
    form.capacity = table.capacity;
    form.location = table.location;
    form.operational_status = table.operational_status;
    form.description = table.description ?? '';
    modalOpen.value = true;
};

const submitForm = () => {
    if (form.processing) return;
    if (editing.value) {
        form.put(route('manage.tables.update', editing.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('manage.tables.store'), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const quickStatus = (table: ManagedTable, nextStatus: string) => {
    router.patch(
        route('manage.tables.status', table.id),
        { operational_status: nextStatus },
        { preserveScroll: true }
    );
};

const confirmDelete = () => {
    if (!deleting.value || deletingBusy.value) return;
    deletingBusy.value = true;
    router.delete(route('manage.tables.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingBusy.value = false;
            deleting.value = null;
        },
    });
};
</script>

<template>
    <Head title="Tables Management" />

    <AdminLayout title="Tables Management" breadcrumb="Tables">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Operational Summary Cards -->
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Total Tables</p>
                    <p class="mt-2 text-2xl font-bold text-cafien-espresso">{{ props.summary.total }}</p>
                </div>
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-success">Operational Active</p>
                    <p class="mt-2 text-2xl font-bold text-cafien-espresso">{{ props.summary.active }}</p>
                </div>
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-warning">Maintenance</p>
                    <p class="mt-2 text-2xl font-bold text-cafien-espresso">{{ props.summary.maintenance }}</p>
                </div>
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Inactive</p>
                    <p class="mt-2 text-2xl font-bold text-cafien-espresso">{{ props.summary.inactive }}</p>
                </div>
            </section>

            <!-- Filter Bar + Add Button -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center" @submit.prevent="applyFilters">
                    <div class="relative flex-1 max-w-md">
                        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-cafien-muted" aria-hidden="true" />
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search table number or area..."
                            class="w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite py-2 pl-10 pr-3 text-sm focus:border-cafien-caramel focus:outline-none"
                        />
                    </div>
                    <select
                        v-model="statusFilter"
                        aria-label="Filter by operational status"
                        class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm"
                        @change="applyFilters"
                    >
                        <option value="">All Operational Status</option>
                        <option value="active">Active</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast">
                        Filter
                    </button>
                </form>

                <button
                    v-if="props.canManage"
                    type="button"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm hover:bg-cafien-roast"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    Add Table
                </button>
            </div>

            <!-- Table List -->
            <div class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite shadow-cafien-sm">
                <div v-if="props.tables.data.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-cafien-cream-deep text-left text-sm">
                        <thead class="bg-cafien-cream/60 text-xs font-semibold uppercase tracking-wider text-cafien-muted">
                            <tr>
                                <th class="px-5 py-3.5">Table</th>
                                <th class="px-5 py-3.5">Capacity &amp; Area</th>
                                <th class="px-5 py-3.5">Operational Status</th>
                                <th class="px-5 py-3.5">AI Occupancy</th>
                                <th class="px-5 py-3.5">Reservations</th>
                                <th v-if="props.canManage" class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-cafien-cream-deep/70">
                            <tr v-for="table in props.tables.data" :key="table.id" class="hover:bg-cafien-cream/30">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-cafien-espresso">{{ table.table_number }}</p>
                                    <p v-if="table.description" class="max-w-xs truncate text-xs text-cafien-muted">
                                        {{ table.description }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-cafien-ink">{{ table.capacity }} seats</p>
                                    <p class="text-xs text-cafien-muted">{{ table.location }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <select
                                        v-if="props.canManage"
                                        :value="table.operational_status"
                                        :aria-label="`Change operational status for ${table.table_number}`"
                                        class="rounded-lg border px-2.5 py-1 text-xs font-semibold"
                                        :class="{
                                            'border-cafien-success/30 bg-cafien-success-soft text-cafien-success':
                                                table.operational_status === 'active',
                                            'border-cafien-warning/30 bg-cafien-warning-soft text-cafien-warning':
                                                table.operational_status === 'maintenance',
                                            'border-cafien-cream-deep bg-cafien-cream text-cafien-muted':
                                                table.operational_status === 'inactive',
                                        }"
                                        @change="quickStatus(table, ($event.target as HTMLSelectElement).value)"
                                    >
                                        <option value="active">Active</option>
                                        <option value="maintenance">Maintenance</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize"
                                        :class="{
                                            'bg-cafien-success-soft text-cafien-success': table.operational_status === 'active',
                                            'bg-cafien-warning-soft text-cafien-warning': table.operational_status === 'maintenance',
                                            'bg-cafien-cream text-cafien-muted': table.operational_status === 'inactive',
                                        }"
                                    >
                                        <CheckCircle2 v-if="table.operational_status === 'active'" class="h-3 w-3" aria-hidden="true" />
                                        <Wrench v-else-if="table.operational_status === 'maintenance'" class="h-3 w-3" aria-hidden="true" />
                                        {{ table.operational_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-semibold capitalize"
                                        :class="{
                                            'bg-cafien-success-soft text-cafien-success': table.occupancy_status === 'available',
                                            'bg-cafien-espresso text-cafien-offwhite': table.occupancy_status === 'occupied',
                                            'bg-cafien-cream text-cafien-muted': table.occupancy_status === 'unknown',
                                        }"
                                    >
                                        {{ table.occupancy_status === 'unknown' ? 'Unknown' : table.occupancy_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        v-if="table.upcoming_reservations_count !== null"
                                        class="text-xs font-medium"
                                        :class="
                                            table.upcoming_reservations_count > 0
                                                ? 'text-cafien-espresso font-semibold'
                                                : 'text-cafien-muted'
                                        "
                                    >
                                        {{ table.upcoming_reservations_count }} upcoming
                                    </span>
                                    <span v-else class="text-xs text-cafien-muted">—</span>
                                </td>
                                <td v-if="props.canManage" class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" class="rounded-lg p-2 text-cafien-roast hover:bg-cafien-cream" @click="openEdit(table)">
                                            <Pencil class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                        <button type="button" class="rounded-lg p-2 text-cafien-danger hover:bg-cafien-danger-soft" @click="deleting = table">
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-6 py-14 text-center">
                    <Armchair class="mx-auto h-8 w-8 text-cafien-muted" aria-hidden="true" />
                    <p class="mt-3 text-sm font-semibold text-cafien-espresso">No tables registered</p>
                </div>

                <div
                    v-if="props.tables.last_page > 1"
                    class="flex items-center justify-between border-t border-cafien-cream-deep px-5 py-3.5 text-xs text-cafien-muted"
                >
                    <span>Showing {{ props.tables.from }}–{{ props.tables.to }} of {{ props.tables.total }}</span>
                    <div class="flex gap-1">
                        <template v-for="(link, idx) in props.tables.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-lg px-3 py-1.5 font-semibold"
                                :class="
                                    link.active
                                        ? 'bg-cafien-espresso text-cafien-offwhite'
                                        : 'border border-cafien-cream-deep bg-cafien-offwhite text-cafien-espresso'
                                "
                            >
                                <span v-html="link.label" />
                            </Link>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Table Modal -->
        <div v-if="modalOpen" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-cafien-espresso/60 backdrop-blur-[2px]" @click="!form.processing && (modalOpen = false)" />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-lg">
                <div class="flex items-center justify-between border-b border-cafien-cream-deep pb-4">
                    <h2 class="text-lg font-bold text-cafien-espresso">{{ editing ? 'Edit Table' : 'Add Table' }}</h2>
                    <button type="button" class="rounded-lg p-1.5 text-cafien-muted hover:bg-cafien-cream" @click="modalOpen = false">
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="submitForm">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="tbl-number" class="block text-xs font-semibold text-cafien-ink">Table Number *</label>
                            <input
                                id="tbl-number"
                                v-model="form.table_number"
                                type="text"
                                placeholder="e.g. T-09"
                                required
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            />
                            <p v-if="form.errors.table_number" class="mt-1 text-xs text-cafien-danger">{{ form.errors.table_number }}</p>
                        </div>
                        <div>
                            <label for="tbl-cap" class="block text-xs font-semibold text-cafien-ink">Capacity *</label>
                            <input
                                id="tbl-cap"
                                v-model.number="form.capacity"
                                type="number"
                                min="1"
                                max="50"
                                required
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            />
                            <p v-if="form.errors.capacity" class="mt-1 text-xs text-cafien-danger">{{ form.errors.capacity }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="tbl-loc" class="block text-xs font-semibold text-cafien-ink">Area / Location *</label>
                            <input
                                id="tbl-loc"
                                v-model="form.location"
                                type="text"
                                placeholder="Indoor Main"
                                required
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            />
                            <p v-if="form.errors.location" class="mt-1 text-xs text-cafien-danger">{{ form.errors.location }}</p>
                        </div>
                        <div>
                            <label for="tbl-status" class="block text-xs font-semibold text-cafien-ink">Operational Status *</label>
                            <select
                                id="tbl-status"
                                v-model="form.operational_status"
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm"
                            >
                                <option value="active">Active</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="tbl-desc" class="block text-xs font-semibold text-cafien-ink">Notes / Description</label>
                        <textarea
                            id="tbl-desc"
                            v-model="form.description"
                            rows="3"
                            class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                        />
                    </div>

                    <div class="flex justify-end gap-2.5 border-t border-cafien-cream-deep pt-4">
                        <button type="button" class="rounded-xl border border-cafien-cream-deep px-4 py-2 text-sm font-semibold text-cafien-espresso" @click="modalOpen = false">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast disabled:opacity-55"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                            <span>{{ editing ? 'Save Changes' : 'Add Table' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <ConfirmModal
            :open="Boolean(deleting)"
            title="Delete Table"
            :message="`Are you sure you want to delete table ${deleting?.table_number ?? ''}?`"
            confirm-label="Delete Table"
            :processing="deletingBusy"
            @close="deleting = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
