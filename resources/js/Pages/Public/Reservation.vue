<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Armchair,
    CalendarClock,
    CheckCircle2,
    Clock,
    Info,
    Loader2,
    Search,
    Users,
} from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import type { OperatingHourItem, ReservationTableItem, SharedPageProps } from '@/types';

const props = defineProps<{
    operatingHours: OperatingHourItem[];
    policy: {
        timezone: string;
        min_date: string;
        default_duration_minutes: number;
        pending_hold_minutes: number;
    };
    canLogin: boolean;
    canRegister: boolean;
}>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);

const form = useForm({
    reservation_date: props.policy.min_date,
    start_time: '10:00',
    duration_minutes: props.policy.default_duration_minutes || 90,
    guest_count: 2,
    table_ids: [] as number[],
    notes: '',
});

const checking = ref(false);
const hasChecked = ref(false);
const availabilityError = ref<string | null>(null);
const computedEndTime = ref<string | null>(null);
const availableTables = ref<ReservationTableItem[]>([]);

const selectedCapacity = computed(() =>
    availableTables.value
        .filter((t) => form.table_ids.includes(t.id))
        .reduce((sum, t) => sum + t.capacity, 0)
);

const capacitySufficient = computed(
    () => form.table_ids.length > 0 && selectedCapacity.value >= form.guest_count
);

const checkAvailability = async () => {
    if (checking.value) return;
    checking.value = true;
    availabilityError.value = null;
    form.table_ids = [];
    form.clearErrors();

    try {
        const response = await window.axios.get(route('reservation.availability'), {
            params: {
                reservation_date: form.reservation_date,
                start_time: form.start_time,
                duration_minutes: form.duration_minutes,
                guest_count: form.guest_count,
            },
        });

        hasChecked.value = true;
        computedEndTime.value = response.data.end_time ?? null;

        if (!response.data.valid) {
            availabilityError.value = response.data.error || 'Selected time slot is unavailable.';
            availableTables.value = [];
        } else {
            availableTables.value = response.data.tables ?? [];
        }
    } catch (err: unknown) {
        hasChecked.value = true;
        availableTables.value = [];
        const axiosErr = err as { response?: { data?: { message?: string } } };
        availabilityError.value =
            axiosErr?.response?.data?.message || 'Unable to check table availability. Please verify your date and time.';
    } finally {
        checking.value = false;
    }
};

const toggleTable = (tableId: number) => {
    if (form.table_ids.includes(tableId)) {
        form.table_ids = form.table_ids.filter((id) => id !== tableId);
    } else if (form.table_ids.length < 5) {
        form.table_ids = [...form.table_ids, tableId];
    }
};

const submitReservation = () => {
    if (form.processing || !capacitySufficient.value) return;
    form.post(route('reservation.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Table Reservation" />

    <PublicLayout>
        <section class="border-b border-cafien-cream-deep bg-cafien-offwhite">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                    <CalendarClock class="h-4 w-4" aria-hidden="true" />
                    <span>Cafien Table Booking</span>
                </div>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-cafien-espresso sm:text-4xl">
                    Reserve Your Table
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-cafien-muted">
                    Choose your date, time, and party size to check real-time table availability against our operating schedule.
                </p>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Left: Interactive Booking Flow -->
                <div class="space-y-6 lg:col-span-8">
                    <!-- Step 1: Date, Time, Guests -->
                    <form
                        class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm space-y-5"
                        @submit.prevent="checkAvailability"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-cafien-espresso">1. Select Date, Time &amp; Party Size</h2>
                            <span class="text-xs text-cafien-muted">{{ props.policy.timezone }}</span>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label for="res-date" class="block text-xs font-semibold text-cafien-ink">Date *</label>
                                <input
                                    id="res-date"
                                    v-model="form.reservation_date"
                                    type="date"
                                    :min="props.policy.min_date"
                                    required
                                    class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3 py-2.5 text-sm transition focus:border-cafien-caramel focus:outline-none focus:ring-2 focus:ring-brand-600/20"
                                />
                                <p v-if="form.errors.reservation_date" class="mt-1 text-xs text-cafien-danger">
                                    {{ form.errors.reservation_date }}
                                </p>
                            </div>

                            <div>
                                <label for="res-time" class="block text-xs font-semibold text-cafien-ink">Start Time *</label>
                                <input
                                    id="res-time"
                                    v-model="form.start_time"
                                    type="time"
                                    required
                                    class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3 py-2.5 text-sm transition focus:border-cafien-caramel focus:outline-none focus:ring-2 focus:ring-brand-600/20"
                                />
                                <p v-if="form.errors.start_time" class="mt-1 text-xs text-cafien-danger">
                                    {{ form.errors.start_time }}
                                </p>
                            </div>

                            <div>
                                <label for="res-duration" class="block text-xs font-semibold text-cafien-ink">Duration *</label>
                                <select
                                    id="res-duration"
                                    v-model.number="form.duration_minutes"
                                    class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3 py-2.5 text-sm transition focus:border-cafien-caramel focus:outline-none focus:ring-2 focus:ring-brand-600/20"
                                >
                                    <option :value="60">60 minutes</option>
                                    <option :value="90">90 minutes</option>
                                    <option :value="120">2 hours</option>
                                    <option :value="180">3 hours</option>
                                </select>
                            </div>

                            <div>
                                <label for="res-guests" class="block text-xs font-semibold text-cafien-ink">Guests *</label>
                                <input
                                    id="res-guests"
                                    v-model.number="form.guest_count"
                                    type="number"
                                    min="1"
                                    max="30"
                                    required
                                    class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3 py-2.5 text-sm transition focus:border-cafien-caramel focus:outline-none focus:ring-2 focus:ring-brand-600/20"
                                />
                                <p v-if="form.errors.guest_count" class="mt-1 text-xs text-cafien-danger">
                                    {{ form.errors.guest_count }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <p v-if="computedEndTime" class="text-xs text-cafien-muted">
                                Time slot: <strong class="text-cafien-espresso">{{ form.start_time }} – {{ computedEndTime }}</strong>
                            </p>
                            <span v-else class="text-xs text-cafien-muted">
                                Check availability to see open active tables.
                            </span>

                            <button
                                type="submit"
                                :disabled="checking"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-2.5 text-sm font-semibold text-cafien-offwhite shadow-soft transition-all duration-150 hover:bg-cafien-roast active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2 disabled:opacity-55"
                            >
                                <Loader2 v-if="checking" class="h-4 w-4 animate-spin" aria-hidden="true" />
                                <Search v-else class="h-4 w-4" aria-hidden="true" />
                                <span>{{ checking ? 'Checking...' : 'Check Availability' }}</span>
                            </button>
                        </div>
                    </form>

                    <!-- Step 2: Available Table Selection -->
                    <div
                        v-if="hasChecked"
                        class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm space-y-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-cafien-espresso">2. Choose Available Table(s)</h2>
                            <span
                                v-if="availableTables.length > 0"
                                class="rounded-full px-3 py-1 text-xs font-semibold"
                                :class="
                                    capacitySufficient
                                        ? 'bg-cafien-success-soft text-cafien-success'
                                        : 'bg-cafien-cream text-cafien-muted'
                                "
                            >
                                Selected seats: {{ selectedCapacity }} / {{ form.guest_count }} guests
                            </span>
                        </div>

                        <div
                            v-if="availabilityError"
                            role="alert"
                            class="rounded-xl border border-cafien-danger/25 bg-cafien-danger-soft px-4 py-3 text-sm font-medium text-cafien-danger"
                        >
                            {{ availabilityError }}
                        </div>

                        <div
                            v-else-if="availableTables.length === 0"
                            class="rounded-xl border border-dashed border-cafien-cream-deep bg-cafien-cream/40 px-6 py-10 text-center"
                        >
                            <Armchair class="mx-auto h-7 w-7 text-cafien-muted" aria-hidden="true" />
                            <p class="mt-3 text-sm font-semibold text-cafien-espresso">No tables available for this slot</p>
                            <p class="mt-1 text-xs text-cafien-muted">
                                Try selecting an earlier or later time or a different date.
                            </p>
                        </div>

                        <div v-else class="space-y-5">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <button
                                    v-for="table in availableTables"
                                    :key="table.id"
                                    type="button"
                                    :aria-pressed="form.table_ids.includes(table.id)"
                                    class="flex items-start justify-between gap-3 rounded-xl border p-4 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                    :class="
                                        form.table_ids.includes(table.id)
                                            ? 'border-cafien-espresso bg-cafien-espresso/5 ring-1 ring-cafien-espresso'
                                            : 'border-cafien-cream-deep bg-cafien-offwhite hover:border-cafien-caramel'
                                    "
                                    @click="toggleTable(table.id)"
                                >
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-bold text-cafien-espresso">{{ table.table_number }}</span>
                                            <span class="rounded-full bg-cafien-cream px-2 py-0.5 text-[11px] font-medium text-cafien-roast">
                                                {{ table.location }}
                                            </span>
                                        </div>
                                        <p class="mt-1 flex items-center gap-1.5 text-xs text-cafien-muted">
                                            <Users class="h-3.5 w-3.5" aria-hidden="true" />
                                            Up to {{ table.capacity }} guests
                                        </p>
                                        <p v-if="table.description" class="mt-1 text-xs text-cafien-muted">
                                            {{ table.description }}
                                        </p>
                                    </div>
                                    <CheckCircle2
                                        class="h-5 w-5 shrink-0"
                                        :class="form.table_ids.includes(table.id) ? 'text-cafien-espresso' : 'text-cafien-cream-deep'"
                                        aria-hidden="true"
                                    />
                                </button>
                            </div>

                            <p v-if="form.errors.table_ids" role="alert" class="text-xs font-medium text-cafien-danger">
                                {{ form.errors.table_ids }}
                            </p>

                            <!-- Step 3: Notes & Submit (Auth Required) -->
                            <div v-if="user" class="space-y-4 border-t border-cafien-cream-deep pt-5">
                                <div>
                                    <label for="res-notes" class="block text-xs font-semibold text-cafien-ink">
                                        Special Notes (optional)
                                    </label>
                                    <textarea
                                        id="res-notes"
                                        v-model="form.notes"
                                        rows="2"
                                        placeholder="Window preference, power outlet, quiet seating..."
                                        class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                                    />
                                </div>

                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-xs text-cafien-muted">
                                        Pending requests are held for {{ props.policy.pending_hold_minutes }} minutes awaiting confirmation.
                                    </p>
                                    <button
                                        type="button"
                                        :disabled="!capacitySufficient || form.processing"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-6 py-3 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast disabled:cursor-not-allowed disabled:opacity-50"
                                        @click="submitReservation"
                                    >
                                        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                                        <span>{{ form.processing ? 'Submitting...' : 'Submit Reservation' }}</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Guest Prompt -->
                            <div
                                v-else
                                class="rounded-xl border border-cafien-caramel/35 bg-cafien-cream/60 p-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div>
                                    <p class="text-sm font-bold text-cafien-espresso">Sign in to complete your booking</p>
                                    <p class="mt-0.5 text-xs text-cafien-muted">
                                        A Cafien account is required so you can track and manage your reservations securely.
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <Link
                                        v-if="canLogin"
                                        :href="route('login')"
                                        class="rounded-xl bg-cafien-espresso px-4 py-2 text-xs font-semibold text-cafien-offwhite hover:bg-cafien-roast"
                                    >
                                        Sign in
                                    </Link>
                                    <Link
                                        v-if="canRegister"
                                        :href="route('register')"
                                        class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-2 text-xs font-semibold text-cafien-espresso hover:border-cafien-caramel"
                                    >
                                        Create account
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Policy & Hours Sidebar -->
                <aside class="space-y-6 lg:col-span-4">
                    <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm space-y-3">
                        <div class="flex items-center gap-2 text-cafien-espresso">
                            <Info class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                            <h3 class="text-sm font-bold">Reservation Policy</h3>
                        </div>
                        <ul class="space-y-2 text-xs leading-relaxed text-cafien-muted">
                            <li>&bull; You may combine multiple available tables for larger groups.</li>
                            <li>&bull; New bookings enter <strong>Pending</strong> status and hold the selected table(s) for {{ props.policy.pending_hold_minutes }} minutes until confirmed by our team.</li>
                            <li>&bull; You can cancel upcoming reservations anytime from your Guest Portal.</li>
                        </ul>
                    </div>

                    <div class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm">
                        <div class="flex items-center gap-2 text-cafien-espresso">
                            <Clock class="h-4 w-4 text-cafien-caramel-dark" aria-hidden="true" />
                            <h3 class="text-sm font-bold">Operating Hours</h3>
                        </div>
                        <ul class="mt-4 divide-y divide-cafien-cream-deep/60 text-xs">
                            <li
                                v-for="hour in props.operatingHours"
                                :key="hour.id"
                                class="flex items-center justify-between py-2"
                                :class="hour.is_today ? 'font-semibold text-cafien-espresso' : 'text-cafien-muted'"
                            >
                                <span>{{ hour.day_name }}</span>
                                <span>{{ hour.formatted }}</span>
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
