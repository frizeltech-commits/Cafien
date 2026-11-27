<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use App\Support\UserRole;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class OwnerDashboardController extends Controller
{
    public function __invoke(Request $request, ReservationService $reservations): Response
    {
        $internalAccountCount = User::query()
            ->whereHas('role', fn ($q) => $q->whereIn('slug', UserRole::INTERNAL))
            ->count();

        $customerAccountCount = User::query()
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

        return Inertia::render('Owner/Dashboard', [
            'metrics' => [
                'totalTables' => $activeTablesCount,
                'availableTables' => null,
                'occupiedTables' => null,
                'todayReservations' => $todayReservations,
            ],
            'directory' => [
                'internalAccounts' => $internalAccountCount,
                'customerAccounts' => $customerAccountCount,
                'totalAccounts' => $internalAccountCount + $customerAccountCount,
            ],
            'upcomingReservations' => $upcomingReservations,
            'modules' => [
                'tablesReady' => Schema::hasTable('tables'),
                'reservationsReady' => Schema::hasTable('reservations'),
                'monitoringReady' => false,
            ],
        ]);
    }
}
