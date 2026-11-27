<?php

namespace App\Services;

use App\Models\CafeTable;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function shopTimezone(): string
    {
        return (string) (Setting::getValue('shop_timezone', 'Asia/Jakarta') ?: 'Asia/Jakarta');
    }

    public function pendingHoldMinutes(): int
    {
        return max(5, (int) (Setting::getValue('reservation_pending_timeout_minutes', '30') ?: 30));
    }

    public function defaultDurationMinutes(): int
    {
        return max(30, (int) (Setting::getValue('reservation_default_duration_minutes', '90') ?: 90));
    }

    /**
     * Cancel expired pending reservations so they never hold tables indefinitely.
     */
    public function expireStalePending(): int
    {
        return Reservation::query()
            ->where('status', Reservation::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => Reservation::STATUS_CANCELLED,
                'updated_at' => now(),
            ]);
    }

    /**
     * Validate reservation date & time window against shop timezone and operating hours.
     *
     * @return array{valid: bool, error: ?string, start_time: string, end_time: string}
     */
    public function validateSchedule(string $date, string $startTime, int $durationMinutes): array
    {
        $tz = $this->shopTimezone();
        $nowInShop = Carbon::now($tz);

        $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$startTime}", $tz);
        $endCarbon = (clone $startCarbon)->addMinutes($durationMinutes);

        $normalizedStart = $startCarbon->format('H:i:s');
        $normalizedEnd = $endCarbon->format('H:i:s');

        if ($endCarbon->toDateString() !== $startCarbon->toDateString()) {
            return [
                'valid' => false,
                'error' => 'Reservation cannot extend past midnight into the next day.',
                'start_time' => $normalizedStart,
                'end_time' => $normalizedEnd,
            ];
        }

        if ($startCarbon->lt($nowInShop->copy()->subMinutes(1))) {
            return [
                'valid' => false,
                'error' => 'Reservation time must be in the future.',
                'start_time' => $normalizedStart,
                'end_time' => $normalizedEnd,
            ];
        }

        $dayOfWeek = $startCarbon->dayOfWeekIso;
        $hours = OperatingHour::query()->where('day_of_week', $dayOfWeek)->first();

        if (! $hours || $hours->is_closed || ! $hours->open_time || ! $hours->close_time) {
            return [
                'valid' => false,
                'error' => 'Cafien is closed on '.$startCarbon->englishDayOfWeek.'. Please choose another date.',
                'start_time' => $normalizedStart,
                'end_time' => $normalizedEnd,
            ];
        }

        if ($normalizedStart < $hours->open_time || $normalizedEnd > $hours->close_time) {
            return [
                'valid' => false,
                'error' => sprintf(
                    'Selected time is outside operating hours for %s (%s – %s).',
                    $hours->day_name,
                    substr($hours->open_time, 0, 5),
                    substr($hours->close_time, 0, 5)
                ),
                'start_time' => $normalizedStart,
                'end_time' => $normalizedEnd,
            ];
        }

        return [
            'valid' => true,
            'error' => null,
            'start_time' => $normalizedStart,
            'end_time' => $normalizedEnd,
        ];
    }

    /**
     * Find active operational tables that have no overlapping blocking reservation.
     * Note: AI occupancy is intentionally NOT used as booking availability truth.
     *
     * @return Collection<int, CafeTable>
     */
    public function findAvailableTables(string $date, string $startTime, string $endTime): Collection
    {
        $this->expireStalePending();

        $bookedTableIds = DB::table('reservation_tables')
            ->join('reservations', 'reservations.id', '=', 'reservation_tables.reservation_id')
            ->where('reservations.reservation_date', $date)
            ->where(function ($q) {
                $q->where('reservations.status', Reservation::STATUS_CONFIRMED)
                    ->orWhere(function ($pending) {
                        $pending->where('reservations.status', Reservation::STATUS_PENDING)
                            ->where(function ($exp) {
                                $exp->whereNull('reservations.expires_at')
                                    ->orWhere('reservations.expires_at', '>', now());
                            });
                    });
            })
            ->where('reservations.start_time', '<', $endTime)
            ->where('reservations.end_time', '>', $startTime)
            ->pluck('reservation_tables.table_id')
            ->unique()
            ->all();

        return CafeTable::query()
            ->active()
            ->when(! empty($bookedTableIds), fn ($q) => $q->whereNotIn('id', $bookedTableIds))
            ->ordered()
            ->get();
    }

    /**
     * Create a reservation inside a database transaction with row-level locking on selected tables
     * to prevent concurrent double-booking race conditions.
     *
     * @param  array{reservation_date: string, start_time: string, duration_minutes: int, guest_count: int, table_ids: array<int, int>, notes?: ?string}  $data
     *
     * @throws ValidationException
     */
    public function createReservation(User $user, array $data): Reservation
    {
        $schedule = $this->validateSchedule(
            $data['reservation_date'],
            $data['start_time'],
            (int) $data['duration_minutes']
        );

        if (! $schedule['valid']) {
            throw ValidationException::withMessages([
                'start_time' => $schedule['error'] ?? 'Selected time slot is not available.',
            ]);
        }

        $tableIds = array_values(array_unique(array_map('intval', $data['table_ids'])));
        sort($tableIds);

        if (empty($tableIds)) {
            throw ValidationException::withMessages([
                'table_ids' => 'Please select at least one available table.',
            ]);
        }

        return DB::transaction(function () use ($user, $data, $schedule, $tableIds) {
            $this->expireStalePending();

            // Pessimistic row lock on the target tables in deterministic order to avoid deadlocks.
            $lockedTables = CafeTable::query()
                ->whereIn('id', $tableIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lockedTables->count() !== count($tableIds)) {
                throw ValidationException::withMessages([
                    'table_ids' => 'One or more selected tables could not be found.',
                ]);
            }

            $inactive = $lockedTables->first(fn (CafeTable $t) => $t->operational_status !== CafeTable::STATUS_ACTIVE);
            if ($inactive) {
                throw ValidationException::withMessages([
                    'table_ids' => "Table {$inactive->table_number} is currently unavailable ({$inactive->operational_status}).",
                ]);
            }

            $totalCapacity = (int) $lockedTables->sum('capacity');
            if ($totalCapacity < (int) $data['guest_count']) {
                throw ValidationException::withMessages([
                    'table_ids' => "Selected tables seat {$totalCapacity} guests, which is fewer than your party of {$data['guest_count']}.",
                ]);
            }

            $hasConflict = Reservation::query()
                ->where('reservation_date', $data['reservation_date'])
                ->blockingSlot()
                ->where('start_time', '<', $schedule['end_time'])
                ->where('end_time', '>', $schedule['start_time'])
                ->whereHas('tables', fn ($q) => $q->whereIn('tables.id', $tableIds))
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'table_ids' => 'One or more selected tables were just reserved for this time slot. Please choose another table or time.',
                ]);
            }

            $reservation = Reservation::query()->create([
                'user_id' => $user->id,
                'reservation_code' => $this->generateUniqueCode($data['reservation_date']),
                'reservation_date' => $data['reservation_date'],
                'start_time' => $schedule['start_time'],
                'end_time' => $schedule['end_time'],
                'guest_count' => (int) $data['guest_count'],
                'status' => Reservation::STATUS_PENDING,
                'expires_at' => now()->addMinutes($this->pendingHoldMinutes()),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
            ]);

            $reservation->tables()->attach($tableIds);

            return $reservation->load('tables');
        }, 3);
    }

    /**
     * Format a reservation cleanly for Inertia props.
     *
     * @return array<string, mixed>
     */
    public function formatReservation(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'reservation_code' => $reservation->reservation_code,
            'reservation_date' => $reservation->reservation_date instanceof Carbon
                ? $reservation->reservation_date->toDateString()
                : (string) $reservation->reservation_date,
            'start_time' => substr((string) $reservation->start_time, 0, 5),
            'end_time' => substr((string) $reservation->end_time, 0, 5),
            'guest_count' => $reservation->guest_count,
            'status' => $reservation->status,
            'expires_at' => $reservation->expires_at?->toIso8601String(),
            'notes' => $reservation->notes,
            'can_cancel' => $reservation->canBeCancelledByCustomer(),
            'created_at' => $reservation->created_at?->toIso8601String(),
            'customer' => $reservation->relationLoaded('user') && $reservation->user ? [
                'id' => $reservation->user->id,
                'name' => $reservation->user->name,
                'email' => $reservation->user->email,
            ] : null,
            'tables' => $reservation->relationLoaded('tables')
                ? $reservation->tables->map(fn (CafeTable $t) => [
                    'id' => $t->id,
                    'table_number' => $t->table_number,
                    'capacity' => $t->capacity,
                    'location' => $t->location,
                ])->values()->all()
                : [],
        ];
    }

    private function generateUniqueCode(string $date): string
    {
        $compactDate = str_replace('-', '', $date);

        do {
            $code = 'CFN-'.$compactDate.'-'.Str::upper(Str::random(4));
        } while (Reservation::query()->where('reservation_code', $code)->exists());

        return $code;
    }
}
