<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class CustomerDashboardController extends Controller
{
    public function __invoke(Request $request, ReservationService $service): Response
    {
        $list = [];

        if (Schema::hasTable('reservations')) {
            $service->expireStalePending();

            $list = Reservation::query()
                ->with('tables:id,table_number,capacity,location')
                ->where('user_id', $request->user()->id)
                ->orderByDesc('reservation_date')
                ->orderByDesc('start_time')
                ->limit(25)
                ->get()
                ->map(fn (Reservation $r) => $service->formatReservation($r))
                ->all();
        }

        return Inertia::render('Customer/Dashboard', [
            'reservations' => $list,
            'reservationsReady' => Schema::hasTable('reservations'),
        ]);
    }
}
