<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use App\Models\Reservation;
use App\Models\User;
use App\Services\OccupancyService;
use App\Services\ReservationService;
use App\Support\UserRole;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request, ReservationService $reservations, OccupancyService $occupancy): Response
    {
        $staffCount = User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', UserRole::STAFF))
            ->count();

        $customerCount = User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', UserRole::CUSTOMER))
            ->count();

        $activeTablesCount = Schema::hasTable('tables')
            ? CafeTable::query()->active()->count()
            : null;

        $todayReservations = null;
        $upcomingReservations = [];

        if (Schema::hasTable('reservations')) {
            $reservations->expireStalePending();
            $today = Carbon::now($reservations->shopTimezone())->toDateString();

            $todayReservations = Reservation::query()
                ->whereDate('reservation_date', $today)
                ->whereNotIn('status', [Reservation::STATUS_CANCELLED])
                ->count();

            $upcomingReservations = Reservation::query()
                ->with(['user:id,name,email', 'tables:id,table_number,capacity,location'])
                ->whereDate('reservation_date', '>=', $today)
                ->whereIn('status', [Reservation::STATUS_PENDING, Reservation::STATUS_CONFIRMED])
                ->orderBy('reservation_date')
                ->orderBy('start_time')
                ->limit(5)
                ->get()
                ->map(fn (Reservation $r) => $reservations->formatReservation($r))
                ->all();
        }

        $occupancySummary = $occupancy->summary();

        return Inertia::render('Admin/Dashboard', [
            'metrics' => [
                'totalTables' => $activeTablesCount,
                'availableTables' => $occupancySummary['available_tables'],
                'occupiedTables' => $occupancySummary['occupied_tables'],
                'todayReservations' => $todayReservations,
            ],
            'directory' => [
                'staffAccounts' => $staffCount,
                'customerAccounts' => $customerCount,
            ],
            'upcomingReservations' => $upcomingReservations,
            'occupancySummary' => $occupancySummary,
            'modules' => [
                'tablesReady' => Schema::hasTable('tables'),
                'reservationsReady' => Schema::hasTable('reservations'),
                'monitoringReady' => true,
            ],
        ]);
    }
}
