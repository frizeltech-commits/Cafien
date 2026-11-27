<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use App\Models\OccupancyCurrent;
use App\Models\Reservation;
use App\Services\OccupancyService;
use App\Services\ReservationService;
use App\Support\UserRole;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TableController extends Controller
{
    public function index(Request $request, ReservationService $reservations, OccupancyService $occupancy): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(CafeTable::STATUSES)],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $status = isset($validated['status']) ? trim($validated['status']) : '';

        $hasReservations = Schema::hasTable('reservations');
        $today = Carbon::now($reservations->shopTimezone())->toDateString();

        if ($hasReservations) {
            $reservations->expireStalePending();
        }

        $hasOccupancy = Schema::hasTable('occupancy_current');
        $isMonitoringLive = $hasOccupancy && ($occupancy->summary()['status'] === 'live');

        $query = CafeTable::query();

        if ($hasOccupancy) {
            $query->with('occupancyCurrent');
        }

        if ($hasReservations) {
            $query->withCount([
                'reservations as upcoming_reservations_count' => fn ($q) => $q
                    ->whereDate('reservation_date', '>=', $today)
                    ->whereIn('status', [Reservation::STATUS_PENDING, Reservation::STATUS_CONFIRMED]),
            ]);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('table_number', 'like', '%'.$search.'%')
                    ->orWhere('location', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if ($status !== '') {
            $query->where('operational_status', $status);
        }

        $tables = $query
            ->ordered()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (CafeTable $table) => [
                'id' => $table->id,
                'table_number' => $table->table_number,
                'capacity' => $table->capacity,
                'location' => $table->location,
                'operational_status' => $table->operational_status,
                'description' => $table->description,
                // Explicitly separated domain statuses
                'occupancy_status' => ($table->operational_status === CafeTable::STATUS_ACTIVE && $isMonitoringLive && $table->occupancyCurrent)
                    ? $table->occupancyCurrent->status
                    : OccupancyCurrent::STATUS_UNKNOWN,
                'upcoming_reservations_count' => $hasReservations ? (int) $table->upcoming_reservations_count : null,
            ]);

        $summary = [
            'total' => CafeTable::query()->count(),
            'active' => CafeTable::query()->where('operational_status', CafeTable::STATUS_ACTIVE)->count(),
            'maintenance' => CafeTable::query()->where('operational_status', CafeTable::STATUS_MAINTENANCE)->count(),
            'inactive' => CafeTable::query()->where('operational_status', CafeTable::STATUS_INACTIVE)->count(),
        ];

        return Inertia::render('Manage/Tables/Index', [
            'tables' => $tables,
            'summary' => $summary,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'canManage' => (bool) $request->user()?->hasRole([UserRole::OWNER, UserRole::ADMIN]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:32', 'unique:tables,table_number'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'location' => ['required', 'string', 'max:80'],
            'operational_status' => ['required', Rule::in(CafeTable::STATUSES)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        CafeTable::query()->create([
            'table_number' => strtoupper(trim($validated['table_number'])),
            'capacity' => (int) $validated['capacity'],
            'location' => trim($validated['location']),
            'operational_status' => $validated['operational_status'],
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return back()->with('status', 'Table added successfully.');
    }

    public function update(Request $request, CafeTable $table): RedirectResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:32', Rule::unique('tables', 'table_number')->ignore($table->id)],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'location' => ['required', 'string', 'max:80'],
            'operational_status' => ['required', Rule::in(CafeTable::STATUSES)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $table->update([
            'table_number' => strtoupper(trim($validated['table_number'])),
            'capacity' => (int) $validated['capacity'],
            'location' => trim($validated['location']),
            'operational_status' => $validated['operational_status'],
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return back()->with('status', "Table {$table->table_number} updated.");
    }

    public function updateStatus(Request $request, CafeTable $table): RedirectResponse
    {
        $validated = $request->validate([
            'operational_status' => ['required', Rule::in(CafeTable::STATUSES)],
        ]);

        $table->update([
            'operational_status' => $validated['operational_status'],
        ]);

        return back()->with('status', "Operational status updated for {$table->table_number}.");
    }

    public function destroy(CafeTable $table): RedirectResponse
    {
        $number = $table->table_number;
        $table->delete();

        return back()->with('status', "Table {$number} deleted.");
    }
}
