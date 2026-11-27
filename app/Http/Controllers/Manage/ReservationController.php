<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ActivityLogger;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function index(Request $request, ReservationService $service): Response
    {
        $service->expireStalePending();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(Reservation::STATUSES)],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $date = isset($validated['date']) ? trim($validated['date']) : '';
        $status = isset($validated['status']) ? trim($validated['status']) : '';

        $query = Reservation::query()->with(['user:id,name,email', 'tables:id,table_number,capacity,location']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reservation_code', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'));
            });
        }

        if ($date !== '') {
            $query->whereDate('reservation_date', $date);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $reservations = $query
            ->orderByDesc('reservation_date')
            ->orderBy('start_time')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Reservation $reservation) => $service->formatReservation($reservation));

        $today = Carbon::now($service->shopTimezone())->toDateString();

        $summary = [
            'today_total' => Reservation::query()
                ->whereDate('reservation_date', $today)
                ->whereNotIn('status', [Reservation::STATUS_CANCELLED])
                ->count(),
            'pending' => Reservation::query()
                ->where('status', Reservation::STATUS_PENDING)
                ->count(),
            'confirmed_today' => Reservation::query()
                ->whereDate('reservation_date', $today)
                ->where('status', Reservation::STATUS_CONFIRMED)
                ->count(),
            'completed_today' => Reservation::query()
                ->whereDate('reservation_date', $today)
                ->where('status', Reservation::STATUS_COMPLETED)
                ->count(),
        ];

        return Inertia::render('Manage/Reservations/Index', [
            'reservations' => $reservations,
            'summary' => $summary,
            'filters' => [
                'search' => $search,
                'date' => $date,
                'status' => $status,
            ],
            'today' => $today,
        ]);
    }

    public function updateStatus(Request $request, Reservation $reservation, ReservationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Reservation::STATUS_CONFIRMED,
                Reservation::STATUS_CANCELLED,
                Reservation::STATUS_COMPLETED,
                Reservation::STATUS_NO_SHOW,
            ])],
        ]);

        $targetStatus = $validated['status'];

        if ($targetStatus === Reservation::STATUS_CONFIRMED) {
            $conflict = DB::transaction(function () use ($reservation, $service) {
                $service->expireStalePending();
                $reservation->refresh()->load('tables');
                $tableIds = $reservation->tables->pluck('id')->all();

                $hasOverlap = Reservation::query()
                    ->where('id', '!=', $reservation->id)
                    ->whereDate('reservation_date', $reservation->reservation_date)
                    ->blockingSlot()
                    ->where('start_time', '<', $reservation->end_time)
                    ->where('end_time', '>', $reservation->start_time)
                    ->whereHas('tables', fn ($q) => $q->whereIn('tables.id', $tableIds))
                    ->exists();

                if ($hasOverlap) {
                    return true;
                }

                $reservation->update([
                    'status' => Reservation::STATUS_CONFIRMED,
                    'expires_at' => null,
                ]);

                return false;
            });

            if ($conflict) {
                return back()->with('error', 'Cannot confirm: one of the assigned tables is already booked for an overlapping slot.');
            }

            ActivityLogger::record(
                $request->user(),
                'reservation.status_updated',
                "Confirmed reservation {$reservation->reservation_code}.",
                $reservation,
                ['status' => Reservation::STATUS_CONFIRMED]
            );

            return back()->with('status', "Reservation {$reservation->reservation_code} confirmed.");
        }

        $reservation->update([
            'status' => $targetStatus,
            'expires_at' => null,
        ]);

        ActivityLogger::record(
            $request->user(),
            'reservation.status_updated',
            "Updated reservation {$reservation->reservation_code} to {$targetStatus}.",
            $reservation,
            ['status' => $targetStatus]
        );

        return back()->with('status', "Reservation {$reservation->reservation_code} marked as {$targetStatus}.");
    }
}
