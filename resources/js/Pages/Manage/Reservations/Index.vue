<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarClock, Check, CheckCheck, Search, UserX, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import ReservationStatusBadge from '@/Components/ReservationStatusBadge.vue';
import type { Paginated, ReservationItem } from '@/types';

const props = defineProps<{
    reservations: Paginated<ReservationItem>;
    summary: {
        today_total: number;
        pending: number;
        confirmed_today: number;
        completed_today: number;
    };
    filters: {
        search: string;
        date: string;
        status: string;
    };
    today: string;
}>();

const search = ref(props.filters.search);
const dateFilter = ref(props.filters.date);
const statusFilter = ref(props.filters.status);

const pendingAction = ref<{ reservation: ReservationItem; status: 'cancelled' | 'no_show' } | null>(null);
const actionBusy = ref(false);

const applyFilters = () => {
    router.get(
        route('manage.reservations.index'),
        {
            search: search.value.trim() || undefined,
            date: dateFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const resetFilters = () => {
    search.value = '';
    dateFilter.value = '';
    statusFilter.value = '';
    applyFilters();
};

const updateStatus = (reservation: ReservationItem, status: 'confirmed' | 'completed' | 'cancelled' | 'no_show') => {
    router.patch(
        route('manage.reservations.status', reservation.id),
        { status },
        { preserveScroll: true }
    );
};

const executeConfirmedAction = () => {
    if (!pendingAction.value || actionBusy.value) return;
    actionBusy.value = true;
    router.patch(
        route('manage.reservations.status', pendingAction.value.reservation.id),
        { status: pendingAction.value.status },
        {
            preserveScroll: true,
            onFinish: () => {
                actionBusy.value = false;
                pendingAction.value = null;
            },
        }
    );
};
</script>

<template>
    <Head title="Reservations Management" />

    <AdminLayout title="Reservations" breadcrumb="Reservations">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Summary Strip -->
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Today's Bookings</p>
                    <p class="mt-2 text-2xl font-bold text-cafien-espresso">{{ props.summary.today_total }}</p>
                </div>
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-warning">Pending Review</p>
                    <p class="mt-2 text-2xl font-bold text-cafien-espresso">{{ props.summary.pending }}</p>
                </div>
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-success">Confirmed Today</p>
                    <p class="mt-2 text-2xl font-bold text-cafien-espresso">{{ props.summary.confirmed_today }}</p>
                </div>
                <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">Completed Today</p>
                    <p class="mt-2 text-2xl font-bold text-cafien-espresso">{{ props.summary.completed_today }}</p>
                </div>
            </section>

            <!-- Filters -->
            <form
                class="flex flex-col gap-3 rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm md:flex-row md:items-center"
                @submit.prevent="applyFilters"
            >
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-cafien-muted" aria-hidden="true" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search code, guest name, or email..."
                        class="w-full rounded-xl border border-cafien-cream-deep bg-cafien-cream/40 py-2 pl-10 pr-3 text-sm focus:border-cafien-caramel focus:bg-cafien-offwhite focus:outline-none"
                    />
                </div>

                <input
                    v-model="dateFilter"
                    type="date"
                    aria-label="Filter by reservation date"
                    class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm"
                    @change="applyFilters"
                />

                <select
                    v-model="statusFilter"
                    aria-label="Filter by status"
                    class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm"
                    @change="applyFilters"
                >
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="no_show">No-Show</option>
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit" class="rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast">
                        Filter
                    </button>
                    <button
                        v-if="search || dateFilter || statusFilter"
                        type="button"
                        class="rounded-xl border border-cafien-cream-deep px-3 py-2 text-sm text-cafien-muted hover:bg-cafien-cream"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>
            </form>

            <!-- Reservations Table -->
            <div class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite shadow-cafien-sm">
                <div v-if="props.reservations.data.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-cafien-cream-deep text-left text-sm">
                        <thead class="bg-cafien-cream/60 text-xs font-semibold uppercase tracking-wider text-cafien-muted">
                            <tr>
                                <th class="px-5 py-3.5">Code &amp; Guest</th>
                                <th class="px-5 py-3.5">Schedule</th>
                                <th class="px-5 py-3.5">Tables &amp; Party</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-cafien-cream-deep/70">
                            <tr v-for="res in props.reservations.data" :key="res.id" class="hover:bg-cafien-cream/30">
                                <td class="px-5 py-4">
                                    <p class="font-mono text-xs font-bold text-cafien-espresso">{{ res.reservation_code }}</p>
                                    <p class="mt-0.5 font-semibold text-cafien-ink">{{ res.customer?.name ?? 'Unknown' }}</p>
                                    <p class="text-xs text-cafien-muted">{{ res.customer?.email }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-cafien-espresso">{{ res.reservation_date }}</p>
                                    <p class="text-xs text-cafien-muted">{{ res.start_time }} – {{ res.end_time }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-1">
                                        <span
                                            v-for="t in res.tables"
                                            :key="t.id"
                                            class="rounded-md bg-cafien-cream px-2 py-0.5 text-xs font-semibold text-cafien-espresso"
                                        >
                                            {{ t.table_number }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-cafien-muted">{{ res.guest_count }} guests</p>
                                    <p v-if="res.notes" class="mt-0.5 max-w-xs truncate text-xs italic text-cafien-muted">
                                        “{{ res.notes }}”
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <ReservationStatusBadge :status="res.status" />
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <button
                                            v-if="res.status === 'pending'"
                                            type="button"
                                            title="Confirm reservation"
                                            class="inline-flex items-center gap-1 rounded-lg bg-cafien-success-soft px-2.5 py-1.5 text-xs font-semibold text-cafien-success hover:bg-cafien-success/20"
                                            @click="updateStatus(res, 'confirmed')"
                                        >
                                            <Check class="h-3.5 w-3.5" aria-hidden="true" />
                                            Confirm
                                        </button>
                                        <button
                                            v-if="res.status === 'confirmed'"
                                            type="button"
                                            title="Mark completed"
                                            class="inline-flex items-center gap-1 rounded-lg bg-cafien-espresso/10 px-2.5 py-1.5 text-xs font-semibold text-cafien-espresso hover:bg-cafien-espresso/20"
                                            @click="updateStatus(res, 'completed')"
                                        >
                                            <CheckCheck class="h-3.5 w-3.5" aria-hidden="true" />
                                            Complete
                                        </button>
                                        <button
                                            v-if="res.status === 'confirmed'"
                                            type="button"
                                            title="Mark as No-Show"
                                            class="inline-flex items-center gap-1 rounded-lg bg-cafien-warning-soft px-2.5 py-1.5 text-xs font-semibold text-cafien-warning hover:bg-cafien-warning/20"
                                            @click="pendingAction = { reservation: res, status: 'no_show' }"
                                        >
                                            <UserX class="h-3.5 w-3.5" aria-hidden="true" />
                                            No-Show
                                        </button>
                                        <button
                                            v-if="res.status === 'pending' || res.status === 'confirmed'"
                                            type="button"
                                            title="Cancel reservation"
                                            class="inline-flex items-center gap-1 rounded-lg bg-cafien-danger-soft px-2.5 py-1.5 text-xs font-semibold text-cafien-danger hover:bg-cafien-danger/20"
                                            @click="pendingAction = { reservation: res, status: 'cancelled' }"
                                        >
                                            <X class="h-3.5 w-3.5" aria-hidden="true" />
                                            Cancel
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-6 py-14 text-center">
                    <CalendarClock class="mx-auto h-8 w-8 text-cafien-muted" aria-hidden="true" />
                    <p class="mt-3 text-sm font-semibold text-cafien-espresso">No reservations found</p>
                    <p class="mt-1 text-xs text-cafien-muted">Customer bookings will appear here as soon as they are submitted.</p>
                </div>

                <div
                    v-if="props.reservations.last_page > 1"
                    class="flex items-center justify-between border-t border-cafien-cream-deep px-5 py-3.5 text-xs text-cafien-muted"
                >
                    <span>Showing {{ props.reservations.from }}–{{ props.reservations.to }} of {{ props.reservations.total }}</span>
                    <div class="flex gap-1">
                        <template v-for="(link, idx) in props.reservations.links" :key="idx">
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

        <ConfirmModal
            :open="Boolean(pendingAction)"
            :title="pendingAction?.status === 'no_show' ? 'Mark as No-Show' : 'Cancel Reservation'"
            :message="
                pendingAction?.status === 'no_show'
                    ? `Mark reservation ${pendingAction?.reservation.reservation_code} as No-Show?`
                    : `Cancel reservation ${pendingAction?.reservation.reservation_code} and release its assigned table(s)?`
            "
            :confirm-label="pendingAction?.status === 'no_show' ? 'Mark No-Show' : 'Cancel Reservation'"
            :processing="actionBusy"
            @close="pendingAction = null"
            @confirm="executeConfirmedAction"
        />
    </AdminLayout>
</template>
