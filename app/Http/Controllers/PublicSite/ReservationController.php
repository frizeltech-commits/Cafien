<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PublicSiteService;
use App\Services\ReservationService;
use App\Support\UserRole;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function index(PublicSiteService $site, ReservationService $reservations): Response
    {
        $tz = $reservations->shopTimezone();

        return Inertia::render('Public/Reservation', [
            'operatingHours' => $site->operatingHours(),
            'policy' => [
                'timezone' => $tz,
                'min_date' => Carbon::now($tz)->toDateString(),
                'default_duration_minutes' => $reservations->defaultDurationMinutes(),
                'pending_hold_minutes' => $reservations->pendingHoldMinutes(),
            ],
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }

    public function availability(Request $request, ReservationService $reservations): JsonResponse
    {
        $validated = $request->validate([
            'reservation_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $schedule = $reservations->validateSchedule(
            $validated['reservation_date'],
            $validated['start_time'],
            (int) $validated['duration_minutes']
        );

        if (! $schedule['valid']) {
            return response()->json([
                'valid' => false,
                'error' => $schedule['error'],
                'end_time' => substr($schedule['end_time'], 0, 5),
                'tables' => [],
                'total_available_capacity' => 0,
            ]);
        }

        $tables = $reservations->findAvailableTables(
            $validated['reservation_date'],
            $schedule['start_time'],
            $schedule['end_time']
        );

        return response()->json([
            'valid' => true,
            'error' => null,
            'end_time' => substr($schedule['end_time'], 0, 5),
            'total_available_capacity' => (int) $tables->sum('capacity'),
            'tables' => $tables->map(fn (CafeTable $t) => [
                'id' => $t->id,
                'table_number' => $t->table_number,
                'capacity' => $t->capacity,
                'location' => $t->location,
                'description' => $t->description,
            ])->values()->all(),
        ]);
    }

    public function store(Request $request, ReservationService $reservations): RedirectResponse
    {
        $validated = $request->validate([
            'reservation_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:30'],
            'table_ids' => ['required', 'array', 'min:1', 'max:5'],
            'table_ids.*' => ['required', 'integer', 'distinct'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $reservation = $reservations->createReservation($user, $validated);

        $redirectRoute = $user->hasRole(UserRole::CUSTOMER)
            ? 'customer.dashboard'
            : 'manage.reservations.index';

        return redirect()
            ->route($redirectRoute)
            ->with('status', "Reservation {$reservation->reservation_code} created (Pending confirmation).");
    }

    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ((int) $reservation->user_id !== (int) $user->id) {
            abort(403, 'You can only cancel your own reservations.');
        }

        if (! $reservation->canBeCancelledByCustomer()) {
            return back()->with('error', 'This reservation can no longer be cancelled.');
        }

        $reservation->update([
            'status' => Reservation::STATUS_CANCELLED,
            'expires_at' => null,
        ]);

        return back()->with('status', "Reservation {$reservation->reservation_code} has been cancelled.");
    }
}
