<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OccupancySnapshot;
use App\Models\Reservation;
use App\Models\Setting;
use App\Support\UserRole;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    private const MIN_SNAPSHOTS_FOR_BUSY_HOURS = 10;

    public function index(Request $request): Response
    {
        $tz = (string) (Setting::getValue('shop_timezone', 'Asia/Jakarta') ?: 'Asia/Jakarta');
        $today = Carbon::now($tz)->toDateString();
        $defaultFrom = Carbon::now($tz)->subDays(13)->toDateString();

        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $fromDate = $validated['from'] ?? $defaultFrom;
        $toDate = $validated['to'] ?? $today;

        $startUtc = Carbon::createFromFormat('Y-m-d H:i:s', "{$fromDate} 00:00:00", $tz)->utc();
        $endUtc = Carbon::createFromFormat('Y-m-d H:i:s', "{$toDate} 23:59:59", $tz)->utc();

        // 1. Occupancy snapshots (actual historical data only)
        $snapshots = Schema::hasTable('occupancy_snapshots')
            ? OccupancySnapshot::query()
                ->whereBetween('recorded_at', [$startUtc, $endUtc])
                ->orderBy('recorded_at')
                ->get()
            : collect();

        $dailyOccupancy = $snapshots
            ->groupBy(fn (OccupancySnapshot $s) => $s->recorded_at->copy()->setTimezone($tz)->toDateString())
            ->map(function ($group, string $date): array {
                $avgPct = round((float) $group->avg('occupancy_percentage'), 1);
                $peakPct = round((float) $group->max('occupancy_percentage'), 1);
                $avgOccupied = round((float) $group->avg('occupied_tables'), 1);

                return [
                    'date' => $date,
                    'samples' => $group->count(),
                    'avg_occupancy_pct' => $avgPct,
                    'peak_occupancy_pct' => $peakPct,
                    'avg_occupied_tables' => $avgOccupied,
                ];
            })
            ->sortKeysDesc()
            ->values()
            ->all();

        $hasEnoughBusyHoursData = $snapshots->count() >= self::MIN_SNAPSHOTS_FOR_BUSY_HOURS;

        $busyHours = $hasEnoughBusyHoursData
            ? $snapshots
                ->groupBy(fn (OccupancySnapshot $s) => (int) $s->recorded_at->copy()->setTimezone($tz)->format('H'))
                ->map(function ($group, int $hour): array {
                    return [
                        'hour' => $hour,
                        'label' => sprintf('%02d:00', $hour),
                        'samples' => $group->count(),
                        'avg_occupancy_pct' => round((float) $group->avg('occupancy_percentage'), 1),
                        'peak_occupancy_pct' => round((float) $group->max('occupancy_percentage'), 1),
                    ];
                })
                ->sortByDesc('avg_occupancy_pct')
                ->values()
                ->all()
            : [];

        // 2. Reservation analytics
        $reservations = Schema::hasTable('reservations')
            ? Reservation::query()
                ->whereBetween('reservation_date', [$fromDate, $toDate])
                ->get()
            : collect();

        $totalReservations = $reservations->count();
        $confirmedCount = $reservations->where('status', Reservation::STATUS_CONFIRMED)->count();
        $completedCount = $reservations->where('status', Reservation::STATUS_COMPLETED)->count();
        $pendingCount = $reservations->where('status', Reservation::STATUS_PENDING)->count();
        $cancelledCount = $reservations->where('status', Reservation::STATUS_CANCELLED)->count();
        $noShowCount = $reservations->where('status', Reservation::STATUS_NO_SHOW)->count();

        $reservationStats = [
            'total' => $totalReservations,
            'pending' => $pendingCount,
            'confirmed' => $confirmedCount,
            'completed' => $completedCount,
            'cancelled' => $cancelledCount,
            'no_show' => $noShowCount,
            'cancellation_rate' => $totalReservations > 0
                ? round(($cancelledCount / $totalReservations) * 100, 1)
                : null,
            'no_show_rate' => $totalReservations > 0
                ? round(($noShowCount / $totalReservations) * 100, 1)
                : null,
            'total_guests' => (int) $reservations
                ->whereNotIn('status', [Reservation::STATUS_CANCELLED, Reservation::STATUS_NO_SHOW])
                ->sum('guest_count'),
        ];

        // 3. Audit trail (Owner & Admin only; Staff gets limited operational view)
        $canViewAuditLogs = (bool) $request->user()?->hasRole([UserRole::OWNER, UserRole::ADMIN]);
        $activityLogs = [];

        if ($canViewAuditLogs && Schema::hasTable('activity_logs')) {
            $activityLogs = ActivityLog::query()
                ->with('user:id,name,email')
                ->whereBetween('created_at', [$startUtc, $endUtc])
                ->orderByDesc('created_at')
                ->limit(40)
                ->get()
                ->map(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'subject_type' => $log->subject_type,
                    'subject_id' => $log->subject_id,
                    'description' => $log->description,
                    'actor_name' => $log->user?->name ?? 'System',
                    'actor_email' => $log->user?->email,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->values()
                ->all();
        }

        return Inertia::render('Manage/Reports/Index', [
            'filters' => [
                'from' => $fromDate,
                'to' => $toDate,
            ],
            'timezone' => $tz,
            'occupancySummary' => [
                'total_snapshots' => $snapshots->count(),
                'min_samples_for_busy_hours' => self::MIN_SNAPSHOTS_FOR_BUSY_HOURS,
                'has_enough_busy_hours_data' => $hasEnoughBusyHoursData,
                'overall_avg_pct' => $snapshots->isNotEmpty()
                    ? round((float) $snapshots->avg('occupancy_percentage'), 1)
                    : null,
                'overall_peak_pct' => $snapshots->isNotEmpty()
                    ? round((float) $snapshots->max('occupancy_percentage'), 1)
                    : null,
            ],
            'dailyOccupancy' => $dailyOccupancy,
            'busyHours' => $busyHours,
            'reservationStats' => $reservationStats,
            'canViewAuditLogs' => $canViewAuditLogs,
            'activityLogs' => $activityLogs,
        ]);
    }
}
