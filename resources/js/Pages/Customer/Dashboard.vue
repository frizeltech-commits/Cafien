<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, CalendarClock, Coffee, Mail, User, X } from 'lucide-vue-next';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import ReservationStatusBadge from '@/Components/ReservationStatusBadge.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { useGreeting } from '@/composables/useGreeting';
import type { ReservationItem, SharedPageProps } from '@/types';

const props = defineProps<{
    reservations: ReservationItem[];
    reservationsReady: boolean;
}>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);
const { greeting, formattedDate } = useGreeting();

const activeReservations = computed(() =>
    props.reservations.filter((r) => r.status === 'pending' || r.status === 'confirmed')
);

const pastReservations = computed(() =>
    props.reservations.filter((r) => r.status !== 'pending' && r.status !== 'confirmed')
);

const cancelling = ref<ReservationItem | null>(null);
const cancelBusy = ref(false);

const confirmCancel = () => {
    if (!cancelling.value || cancelBusy.value) return;
    cancelBusy.value = true;
    router.patch(
        route('reservations.cancel', cancelling.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                cancelBusy.value = false;
                cancelling.value = null;
            },
        }
    );
};
</script>

<template>
    <Head title="My Account" />

    <CustomerLayout>
        <div class="space-y-6">
            <!-- Flash feedback -->
            <div
                v-if="flash?.status"
                role="status"
                class="rounded-xl border border-cafien-success/25 bg-cafien-success-soft px-4 py-3 text-sm font-medium text-cafien-success"
            >
                {{ flash.status }}
            </div>
            <div
                v-if="flash?.error"
                role="alert"
                class="rounded-xl border border-cafien-danger/25 bg-cafien-danger-soft px-4 py-3 text-sm font-medium text-cafien-danger"
            >
                {{ flash.error }}
            </div>

            <!-- Welcome Header -->
            <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm sm:p-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                            {{ formattedDate }}
                        </p>
                        <h1 class="text-2xl font-bold tracking-tight text-cafien-espresso sm:text-3xl">
                            {{ greeting }}, {{ user?.name }}
                        </h1>
                        <p class="max-w-xl text-sm text-cafien-muted">
                            Manage your profile details, upcoming table bookings, and visit history at Cafien.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <Link
                            :href="route('public.reservation.index')"
                            class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast"
                        >
                            <CalendarClock class="h-4 w-4" aria-hidden="true" />
                            <span>Reserve a Table</span>
                        </Link>
                        <Link
                            :href="route('home')"
                            class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-2.5 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel"
                        >
                            <span>Cafien Website</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Content Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Account Summary -->
                <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm lg:col-span-4 self-start">
                    <div class="flex items-center justify-between gap-2 pb-4 border-b border-cafien-cream-deep">
                        <h2 class="text-base font-semibold text-cafien-espresso">Account Summary</h2>
                        <RoleBadge v-if="user" :role="user.role" :label="user.role_label" />
                    </div>

                    <dl v-if="user" class="mt-4 space-y-3.5 text-sm">
                        <div class="flex items-start gap-3">
                            <User class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel-dark" aria-hidden="true" />
                            <div>
                                <dt class="text-xs text-cafien-muted">Full Name</dt>
                                <dd class="font-medium text-cafien-ink">{{ user.name }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <Mail class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel-dark" aria-hidden="true" />
                            <div>
                                <dt class="text-xs text-cafien-muted">Email Address</dt>
                                <dd class="font-medium text-cafien-ink break-all">{{ user.email }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <Coffee class="mt-0.5 h-4 w-4 shrink-0 text-cafien-caramel-dark" aria-hidden="true" />
                            <div>
                                <dt class="text-xs text-cafien-muted">Membership</dt>
                                <dd class="font-medium text-cafien-ink">Cafien Guest Account</dd>
                            </div>
                        </div>
                    </dl>

                    <div class="mt-6 border-t border-cafien-cream-deep pt-4">
                        <Link
                            :href="route('profile.edit')"
                            class="inline-flex w-full items-center justify-center rounded-xl border border-cafien-cream-deep bg-cafien-cream/60 px-4 py-2.5 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream"
                        >
                            Edit Profile &amp; Password
                        </Link>
                    </div>
                </section>

                <!-- Reservations Column -->
                <div class="space-y-6 lg:col-span-8">
                    <!-- Active Reservations -->
                    <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <div class="flex items-center justify-between gap-2 pb-4 border-b border-cafien-cream-deep">
                            <div>
                                <h2 class="text-base font-semibold text-cafien-espresso">Active Reservations</h2>
                                <p class="text-xs text-cafien-muted">Pending and confirmed upcoming visits</p>
                            </div>
                            <Link
                                :href="route('public.reservation.index')"
                                class="text-xs font-semibold text-cafien-caramel-dark hover:underline"
                            >
                                + New booking
                            </Link>
                        </div>

                        <div v-if="activeReservations.length > 0" class="mt-4 space-y-3">
                            <article
                                v-for="res in activeReservations"
                                :key="res.id"
                                class="rounded-xl border border-cafien-cream-deep bg-cafien-cream/35 p-4"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-cafien-espresso">
                                                {{ res.reservation_code }}
                                            </span>
                                            <ReservationStatusBadge :status="res.status" />
                                        </div>
                                        <p class="mt-1.5 text-sm font-semibold text-cafien-espresso">
                                            {{ res.reservation_date }} &middot; {{ res.start_time }} – {{ res.end_time }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-cafien-muted">
                                            {{ res.guest_count }} guests &middot; Tables:
                                            <span class="font-semibold text-cafien-ink">
                                                {{ res.tables.map((t) => t.table_number).join(', ') }}
                                            </span>
                                        </p>
                                        <p v-if="res.notes" class="mt-1 text-xs italic text-cafien-muted">
                                            Note: “{{ res.notes }}”
                                        </p>
                                    </div>

                                    <button
                                        v-if="res.can_cancel"
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg border border-cafien-danger/25 bg-cafien-danger-soft px-3 py-1.5 text-xs font-semibold text-cafien-danger hover:bg-cafien-danger/15"
                                        @click="cancelling = res"
                                    >
                                        <X class="h-3.5 w-3.5" aria-hidden="true" />
                                        Cancel
                                    </button>
                                </div>
                            </article>
                        </div>

                        <div
                            v-else
                            class="mt-6 flex flex-col items-center justify-center rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-10 text-center"
                        >
                            <CalendarClock class="h-7 w-7 text-cafien-caramel-dark" aria-hidden="true" />
                            <h3 class="mt-3 text-sm font-semibold text-cafien-espresso">No active reservations</h3>
                            <p class="mt-1 max-w-md text-xs text-cafien-muted">
                                Ready for your next visit? Reserve your favorite spot at Cafien in seconds.
                            </p>
                            <Link
                                :href="route('public.reservation.index')"
                                class="mt-4 inline-flex items-center rounded-xl bg-cafien-espresso px-4 py-2 text-xs font-semibold text-cafien-offwhite hover:bg-cafien-roast"
                            >
                                Book a Table
                            </Link>
                        </div>
                    </section>

                    <!-- Reservation History -->
                    <section
                        v-if="pastReservations.length > 0"
                        class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm"
                    >
                        <h2 class="text-base font-semibold text-cafien-espresso pb-3 border-b border-cafien-cream-deep">
                            Reservation History
                        </h2>
                        <ul class="mt-3 divide-y divide-cafien-cream-deep/70 text-sm">
                            <li
                                v-for="res in pastReservations"
                                :key="res.id"
                                class="flex flex-wrap items-center justify-between gap-2 py-3"
                            >
                                <div>
                                    <p class="font-mono text-xs font-semibold text-cafien-espresso">{{ res.reservation_code }}</p>
                                    <p class="text-xs text-cafien-muted">
                                        {{ res.reservation_date }} ({{ res.start_time }}–{{ res.end_time }}) &middot; {{ res.guest_count }} guests
                                    </p>
                                </div>
                                <ReservationStatusBadge :status="res.status" />
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </div>

        <ConfirmModal
            :open="Boolean(cancelling)"
            title="Cancel Reservation"
            :message="`Are you sure you want to cancel reservation ${cancelling?.reservation_code ?? ''}?`"
            confirm-label="Yes, Cancel"
            :processing="cancelBusy"
            @close="cancelling = null"
            @confirm="confirmCancel"
        />
    </CustomerLayout>
</template>
