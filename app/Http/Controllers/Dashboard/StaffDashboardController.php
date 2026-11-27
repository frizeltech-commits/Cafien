<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\OccupancyService;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class StaffDashboardController extends Controller
{
    public function __invoke(Request $request, ReservationService $reservations, OccupancyService $occupancy): Response
    {
        $todayReservations = null;
        $upcoming = [];

        if (Schema::hasTable('reservations')) {
            $reservations->expireStalePending();
            $today = Carbon::now($reservations->shopTimezone())->toDateString();

            $todayReservations = Reservation::query()
                ->whereDate('reservation_date', $today)
                ->whereNotIn('status', [Reservation::STATUS_CANCELLED])
                ->count();

            $upcoming = Reservation::query()
                ->with(['user:id,name,email', 'tables:id,table_number,capacity,location'])
                ->whereDate('reservation_date', '>=', $today)
                ->whereIn('status', [Reservation::STATUS_PENDING, Reservation::STATUS_CONFIRMED])
                ->orderBy('reservation_date')
                ->orderBy('start_time')
                ->limit(8)
                ->get()
                ->map(fn (Reservation $r) => $reservations->formatReservation($r))
                ->all();
        }

        $occupancySummary = $occupancy->summary();

        return Inertia::render('Staff/Dashboard', [
            'operations' => [
                'todayReservations' => $todayReservations,
                'upcomingReservations' => $upcoming,
                'availableTables' => $occupancySummary['available_tables'],
                'occupiedTables' => $occupancySummary['occupied_tables'],
            ],
            'occupancySummary' => $occupancySummary,
            'modules' => [
                'tablesReady' => Schema::hasTable('tables'),
                'reservationsReady' => Schema::hasTable('reservations'),
                'monitoringReady' => true,
            ],
        ]);
    }
}
