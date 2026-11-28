<?php

namespace App\Services;

use App\Models\CafeTable;
use App\Models\Camera;
use App\Models\OccupancyCurrent;
use App\Models\OccupancyLog;
use App\Models\OccupancySnapshot;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\TableRegion;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OccupancyService
{
    public const PUBLIC_STATE_CACHE_KEY = 'cafien.occupancy.public_state';

    public function staleThresholdSeconds(): int
    {
        return max(10, (int) config('services.ai.stale_seconds', 45));
    }

    public function publicCacheTtlSeconds(): int
    {
        if (app()->runningUnitTests() && config('services.ai.public_cache_seconds_force_in_tests') !== true) {
            return 0;
        }

        return max(0, (int) config('services.ai.public_cache_seconds', 2));
    }

    public function liveFrameCacheKey(int $cameraId): string
    {
        return "cafien.occupancy.live_frame.{$cameraId}";
    }

    public function flushPublicCaches(): void
    {
        Cache::forget(self::PUBLIC_STATE_CACHE_KEY);
    }

    public function snapshotIntervalSeconds(): int
    {
        return max(30, (int) config('services.ai.snapshot_interval_seconds', 300));
    }

    /**
     * @return array{quiet_max: int, normal_max: int}
     */
    public function crowdThresholds(): array
    {
        $quietMax = (int) (Setting::getValue('crowd_quiet_max', '30') ?: 30);
        $normalMax = (int) (Setting::getValue('crowd_normal_max', '70') ?: 70);

        $quietMax = max(5, min(90, $quietMax));
        $normalMax = max($quietMax + 1, min(99, $normalMax));

        return [
            'quiet_max' => $quietMax,
            'normal_max' => $normalMax,
        ];
    }

    /**
     * Classify crowd level from occupancy percentage using configured thresholds.
     *
     * @return array{code: string, label: string}
     */
    public function classifyCrowdLevel(float $percentage): array
    {
        $thresholds = $this->crowdThresholds();

        if ($percentage <= $thresholds['quiet_max']) {
            return ['code' => 'quiet', 'label' => 'Sepi'];
        }

        if ($percentage <= $thresholds['normal_max']) {
            return ['code' => 'normal', 'label' => 'Normal'];
        }

        return ['code' => 'busy', 'label' => 'Ramai'];
    }

    /**
     * Ingest a validated batch of per-table occupancy updates from the Python AI worker.
     *
     * @param  array<int, array{table_id: int, status: string, confidence?: float|null}>  $tableItems
     * @return array{updated: int, logged_changes: int, ignored_out_of_order: int, snapshot_recorded: bool}
     *
     * @throws ValidationException
     */
    public function ingestBatch(Camera $camera, Carbon $sourceTimestamp, array $tableItems): array
    {
        if (! $camera->is_active) {
            throw ValidationException::withMessages([
                'camera_id' => 'The specified camera is inactive.',
            ]);
        }

        $activeRegionTableIds = TableRegion::query()
            ->where('camera_id', $camera->id)
            ->where('is_active', true)
            ->pluck('table_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allowedMap = array_flip($activeRegionTableIds);

        foreach ($tableItems as $index => $item) {
            $tid = (int) $item['table_id'];
            if (! isset($allowedMap[$tid])) {
                throw ValidationException::withMessages([
                    "tables.{$index}.table_id" => "Table #{$tid} does not have an active ROI on camera #{$camera->id}.",
                ]);
            }
        }

        $now = now();
        $updated = 0;
        $loggedChanges = 0;
        $ignoredOutOfOrder = 0;

        $snapshotRecorded = DB::transaction(function () use (
            $camera,
            $sourceTimestamp,
            $tableItems,
            $now,
            &$updated,
            &$loggedChanges,
            &$ignoredOutOfOrder
        ): bool {
            foreach ($tableItems as $item) {
                $tableId = (int) $item['table_id'];
                $nextStatus = (string) $item['status'];
                $confidence = array_key_exists('confidence', $item) && $item['confidence'] !== null
                    ? round((float) $item['confidence'], 4)
                    : null;

                $current = OccupancyCurrent::query()
                    ->where('table_id', $tableId)
                    ->lockForUpdate()
                    ->first();

                // Never allow older/out-of-order frames to overwrite newer occupancy state.
                if ($current && $current->source_timestamp && $sourceTimestamp->lt($current->source_timestamp)) {
                    $ignoredOutOfOrder++;

                    continue;
                }

                $previousStatus = $current?->status;

                if ($current) {
                    $current->update([
                        'camera_id' => $camera->id,
                        'status' => $nextStatus,
                        'confidence' => $confidence,
                        'detected_at' => $now,
                        'source_timestamp' => $sourceTimestamp,
                    ]);
                } else {
                    OccupancyCurrent::query()->create([
                        'table_id' => $tableId,
                        'camera_id' => $camera->id,
                        'status' => $nextStatus,
                        'confidence' => $confidence,
                        'detected_at' => $now,
                        'source_timestamp' => $sourceTimestamp,
                    ]);
                }

                $updated++;

                // Log transitions only (avoids flooding occupancy_logs on every sampled frame).
                if ($previousStatus !== $nextStatus) {
                    OccupancyLog::query()->create([
                        'table_id' => $tableId,
                        'camera_id' => $camera->id,
                        'previous_status' => $previousStatus,
                        'status' => $nextStatus,
                        'confidence' => $confidence,
                        'detected_at' => $now,
                        'source_timestamp' => $sourceTimestamp,
                    ]);
                    $loggedChanges++;
                }
            }

            $camera->update([
                'status' => Camera::STATUS_ONLINE,
                'last_processed_at' => $now,
                'last_error' => null,
            ]);

            return $this->recordSnapshotIfDue($camera, $now);
        });

        $this->flushPublicCaches();

        return [
            'updated' => $updated,
            'logged_changes' => $loggedChanges,
            'ignored_out_of_order' => $ignoredOutOfOrder,
            'snapshot_recorded' => $snapshotRecorded,
        ];
    }

    /**
     * Update camera health status from Python AI worker heartbeat/lifecycle hooks.
     */
    public function updateCameraStatus(
        Camera $camera,
        string $status,
        ?string $errorMessage = null,
        ?Carbon $sourceTimestamp = null
    ): void {
        $now = now();

        DB::transaction(function () use ($camera, $status, $errorMessage, $sourceTimestamp, $now): void {
            $update = [
                'status' => $status,
                'last_error' => $status === Camera::STATUS_ERROR
                    ? ($errorMessage ? trim($errorMessage) : 'Camera processing error reported.')
                    : null,
            ];

            if (in_array($status, [Camera::STATUS_ONLINE, Camera::STATUS_PROCESSING], true)) {
                $update['last_processed_at'] = $now;
            }

            $camera->update($update);

            // When camera goes offline or errors, mark its monitored tables unknown so stale states are never shown as live.
            if (in_array($status, [Camera::STATUS_OFFLINE, Camera::STATUS_ERROR], true)) {
                $rows = OccupancyCurrent::query()
                    ->where('camera_id', $camera->id)
                    ->where('status', '!=', OccupancyCurrent::STATUS_UNKNOWN)
                    ->lockForUpdate()
                    ->get();

                foreach ($rows as $row) {
                    $prev = $row->status;
                    $row->update([
                        'status' => OccupancyCurrent::STATUS_UNKNOWN,
                        'confidence' => null,
                        'detected_at' => $now,
                    ]);

                    OccupancyLog::query()->create([
                        'table_id' => $row->table_id,
                        'camera_id' => $camera->id,
                        'previous_status' => $prev,
                        'status' => OccupancyCurrent::STATUS_UNKNOWN,
                        'confidence' => null,
                        'detected_at' => $now,
                        'source_timestamp' => $sourceTimestamp,
                    ]);
                }
            }
        });

        $this->flushPublicCaches();
    }

    /**
     * Compact public summary for homepage and dashboards.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        if (! Schema::hasTable('tables') || ! Schema::hasTable('cameras') || ! Schema::hasTable('occupancy_current')) {
            return $this->offlineSummary();
        }

        $state = $this->computeLiveSnapshotState();

        return [
            'status' => $state['monitoring_status'],
            'label' => $state['monitoring_label'],
            'total_active_tables' => $state['total_active_tables'],
            'available_tables' => $state['available_tables'],
            'occupied_tables' => $state['occupied_tables'],
            'unknown_tables' => $state['unknown_tables'],
            'occupancy_percentage' => $state['occupancy_percentage'],
            'crowd_level' => $state['crowd_level_label'],
            'crowd_level_code' => $state['crowd_level_code'],
            'last_updated_at' => $state['last_updated_at'],
        ];
    }

    public function isPublicLiveVideoEnabled(): bool
    {
        $val = Setting::getValue('public_live_video_enabled', '1');

        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }

    public function liveFrameStoragePath(int $cameraId): string
    {
        return "live-feeds/camera-{$cameraId}.jpg";
    }

    /**
     * Store the latest privacy-blurred live frame on local disk and warm the cache
     * so concurrent viewers do not hit disk repeatedly.
     */
    public function storeLiveFramePayload(Camera $camera, string $bytes, string $mime = 'image/jpeg'): string
    {
        $targetPath = $this->liveFrameStoragePath($camera->id);
        Storage::disk('local')->put($targetPath, $bytes);

        $etag = '"'.sha1($bytes).'"';
        Cache::put(
            $this->liveFrameCacheKey($camera->id),
            [
                'bytes' => $bytes,
                'mime' => $mime ?: 'image/jpeg',
                'etag' => $etag,
            ],
            now()->addSeconds($this->staleThresholdSeconds())
        );

        $camera->update([
            'status' => Camera::STATUS_ONLINE,
            'last_processed_at' => now(),
        ]);

        $this->flushPublicCaches();

        return $etag;
    }

    /**
     * Retrieve the cached frame bytes + ETag, falling back to local storage if cache is cold.
     *
     * @return array{bytes: string, mime: string, etag: string}|null
     */
    public function getCachedLiveFrame(int $cameraId, string $path): ?array
    {
        $cacheKey = $this->liveFrameCacheKey($cameraId);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['bytes'], $cached['etag'])) {
            return [
                'bytes' => (string) $cached['bytes'],
                'mime' => (string) ($cached['mime'] ?? 'image/jpeg'),
                'etag' => (string) $cached['etag'],
            ];
        }

        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        $bytes = Storage::disk('local')->get($path);
        $mime = Storage::disk('local')->mimeType($path) ?: 'image/jpeg';
        $etag = '"'.sha1($bytes).'"';

        $payload = [
            'bytes' => $bytes,
            'mime' => $mime,
            'etag' => $etag,
        ];

        Cache::put($cacheKey, $payload, now()->addSeconds($this->staleThresholdSeconds()));

        return $payload;
    }

    /**
     * Resolve the latest fresh privacy-blurred live feed camera & storage path if public video is enabled.
     *
     * @return array{camera: Camera, path: string}|null
     */
    public function resolveActivePublicLiveFeed(): ?array
    {
        if (! $this->isPublicLiveVideoEnabled() || ! Schema::hasTable('cameras')) {
            return null;
        }

        $staleSeconds = $this->staleThresholdSeconds();
        $now = now();

        $cameras = Camera::query()
            ->where('is_active', true)
            ->whereIn('status', [Camera::STATUS_ONLINE, Camera::STATUS_PROCESSING])
            ->whereNotNull('last_processed_at')
            ->orderByDesc('last_processed_at')
            ->get();

        foreach ($cameras as $camera) {
            if ($camera->last_processed_at->diffInSeconds($now) > $staleSeconds) {
                continue;
            }

            $path = $this->liveFrameStoragePath($camera->id);
            if (Storage::disk('local')->exists($path)) {
                return [
                    'camera' => $camera,
                    'path' => $path,
                ];
            }
        }

        return null;
    }

    /**
     * Full public-safe occupancy payload for `/occupancy` and `/occupancy/live-data`.
     * Cached briefly so many concurrent customers share one database computation.
     * Never exposes raw CCTV paths, RTSP URLs, or personal reservation info.
     *
     * @return array<string, mixed>
     */
    public function buildPublicState(): array
    {
        $ttl = $this->publicCacheTtlSeconds();
        if ($ttl > 0) {
            return Cache::remember(
                self::PUBLIC_STATE_CACHE_KEY,
                now()->addSeconds($ttl),
                fn (): array => $this->computePublicStatePayload()
            );
        }

        return $this->computePublicStatePayload();
    }

    /**
     * @return array<string, mixed>
     */
    private function computePublicStatePayload(): array
    {
        $videoEnabled = $this->isPublicLiveVideoEnabled();

        if (! Schema::hasTable('tables') || ! Schema::hasTable('cameras') || ! Schema::hasTable('occupancy_current')) {
            return [
                'summary' => $this->offlineSummary(),
                'tables' => [],
                'thresholds' => $this->crowdThresholds(),
                'stale_after_seconds' => $this->staleThresholdSeconds(),
                'poll_interval_ms' => 10000,
                'live_video' => [
                    'enabled' => $videoEnabled,
                    'available' => false,
                    'frame_url' => null,
                    'camera_name' => null,
                    'refresh_interval_ms' => 2500,
                    'privacy_blur' => true,
                ],
            ];
        }

        $state = $this->computeLiveSnapshotState();
        $isLive = $state['monitoring_status'] === 'live';
        $reservedNowIds = $this->currentlyReservedTableIds();
        $activeFeed = $isLive ? $this->resolveActivePublicLiveFeed() : null;

        $tables = CafeTable::query()
            ->with('occupancyCurrent')
            ->ordered()
            ->get()
            ->map(function (CafeTable $table) use ($isLive, $reservedNowIds): array {
                $aiStatus = OccupancyCurrent::STATUS_UNKNOWN;
                $detectedAt = null;

                if ($table->operational_status === CafeTable::STATUS_ACTIVE && $isLive && $table->occupancyCurrent) {
                    $aiStatus = $table->occupancyCurrent->status;
                    $detectedAt = $table->occupancyCurrent->detected_at?->toIso8601String();
                }

                return [
                    'id' => $table->id,
                    'table_number' => $table->table_number,
                    'capacity' => $table->capacity,
                    'location' => $table->location,
                    'operational_status' => $table->operational_status,
                    // Strictly separate AI occupancy from operational status and scheduled reservations.
                    'occupancy_status' => $aiStatus,
                    'has_active_reservation' => in_array($table->id, $reservedNowIds, true),
                    'last_detected_at' => $detectedAt,
                ];
            })
            ->values()
            ->all();

        return [
            'summary' => [
                'status' => $state['monitoring_status'],
                'label' => $state['monitoring_label'],
                'total_active_tables' => $state['total_active_tables'],
                'available_tables' => $state['available_tables'],
                'occupied_tables' => $state['occupied_tables'],
                'unknown_tables' => $state['unknown_tables'],
                'occupancy_percentage' => $state['occupancy_percentage'],
                'crowd_level' => $state['crowd_level_label'],
                'crowd_level_code' => $state['crowd_level_code'],
                'last_updated_at' => $state['last_updated_at'],
            ],
            'tables' => $tables,
            'thresholds' => $this->crowdThresholds(),
            'stale_after_seconds' => $this->staleThresholdSeconds(),
            'poll_interval_ms' => 10000,
            'live_video' => [
                'enabled' => $videoEnabled,
                'available' => $activeFeed !== null,
                'frame_url' => $activeFeed !== null ? route('public.occupancy.live-frame') : null,
                'camera_name' => $activeFeed !== null ? $activeFeed['camera']->name : null,
                'refresh_interval_ms' => 2500,
                'privacy_blur' => true,
            ],
        ];
    }

    /**
     * Full operational monitoring state for Owner, Admin, and Staff (`/manage/monitoring`).
     *
     * @return array<string, mixed>
     */
    public function buildAdminMonitoringState(): array
    {
        $public = $this->buildPublicState();
        $staleSeconds = $this->staleThresholdSeconds();
        $now = now();

        $cameras = Camera::query()
            ->withCount([
                'regions',
                'regions as active_regions_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->orderBy('id')
            ->get()
            ->map(function (Camera $camera) use ($staleSeconds, $now): array {
                $effectiveStatus = $camera->status;
                if (
                    in_array($camera->status, [Camera::STATUS_ONLINE, Camera::STATUS_PROCESSING], true)
                    && (! $camera->last_processed_at || $camera->last_processed_at->diffInSeconds($now) > $staleSeconds)
                ) {
                    $effectiveStatus = 'stale';
                }

                return [
                    'id' => $camera->id,
                    'name' => $camera->name,
                    'source_type' => $camera->source_type,
                    'source_path_masked' => $camera->maskedSourcePath(),
                    'status' => $camera->status,
                    'effective_status' => $effectiveStatus,
                    'is_active' => $camera->is_active,
                    'regions_count' => (int) $camera->regions_count,
                    'active_regions_count' => (int) $camera->active_regions_count,
                    'last_processed_at' => $camera->last_processed_at?->toIso8601String(),
                    'last_error' => $camera->last_error,
                ];
            })
            ->values()
            ->all();

        $isLive = $public['summary']['status'] === 'live';
        $reservedNowIds = $this->currentlyReservedTableIds();

        $tables = CafeTable::query()
            ->with(['occupancyCurrent', 'regions' => fn ($q) => $q->where('is_active', true)])
            ->ordered()
            ->get()
            ->map(function (CafeTable $table) use ($isLive, $reservedNowIds): array {
                $current = $table->occupancyCurrent;
                $effectiveOccupancy = ($table->operational_status === CafeTable::STATUS_ACTIVE && $isLive && $current)
                    ? $current->status
                    : OccupancyCurrent::STATUS_UNKNOWN;

                return [
                    'id' => $table->id,
                    'table_number' => $table->table_number,
                    'capacity' => $table->capacity,
                    'location' => $table->location,
                    'operational_status' => $table->operational_status,
                    'occupancy_status' => $effectiveOccupancy,
                    'raw_occupancy_status' => $current?->status ?? OccupancyCurrent::STATUS_UNKNOWN,
                    'confidence' => $current && $current->confidence !== null ? (float) $current->confidence : null,
                    'detected_at' => $current?->detected_at?->toIso8601String(),
                    'has_active_roi' => $table->regions->isNotEmpty(),
                    'has_active_reservation' => in_array($table->id, $reservedNowIds, true),
                ];
            })
            ->values()
            ->all();

        $recentLogs = OccupancyLog::query()
            ->with(['table:id,table_number,location', 'camera:id,name'])
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (OccupancyLog $log) => [
                'id' => $log->id,
                'table_number' => $log->table?->table_number ?? "Table #{$log->table_id}",
                'location' => $log->table?->location,
                'camera_name' => $log->camera?->name,
                'previous_status' => $log->previous_status,
                'status' => $log->status,
                'confidence' => $log->confidence !== null ? (float) $log->confidence : null,
                'detected_at' => $log->detected_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'summary' => $public['summary'],
            'cameras' => $cameras,
            'tables' => $tables,
            'recentLogs' => $recentLogs,
            'thresholds' => $public['thresholds'],
            'stale_after_seconds' => $staleSeconds,
            'poll_interval_ms' => 5000,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function computeLiveSnapshotState(): array
    {
        $staleSeconds = $this->staleThresholdSeconds();
        $now = now();

        $activeCameras = Camera::query()->where('is_active', true)->get();
        $activeTableIds = CafeTable::query()->active()->pluck('id')->all();
        $totalActive = count($activeTableIds);

        if ($activeCameras->isEmpty()) {
            return [
                'monitoring_status' => 'offline',
                'monitoring_label' => 'Monitoring belum aktif',
                'total_active_tables' => $totalActive > 0 ? $totalActive : null,
                'available_tables' => null,
                'occupied_tables' => null,
                'unknown_tables' => null,
                'occupancy_percentage' => null,
                'crowd_level_code' => null,
                'crowd_level_label' => null,
                'last_updated_at' => null,
            ];
        }

        $latestCameraHeartbeat = $activeCameras
            ->pluck('last_processed_at')
            ->filter()
            ->sortDesc()
            ->first();

        $anyCameraOnlineOrProcessing = $activeCameras->contains(
            fn (Camera $c) => in_array($c->status, [Camera::STATUS_ONLINE, Camera::STATUS_PROCESSING], true)
        );

        if (! $latestCameraHeartbeat || ! $anyCameraOnlineOrProcessing) {
            return [
                'monitoring_status' => 'offline',
                'monitoring_label' => 'Kamera monitoring offline',
                'total_active_tables' => $totalActive > 0 ? $totalActive : null,
                'available_tables' => null,
                'occupied_tables' => null,
                'unknown_tables' => null,
                'occupancy_percentage' => null,
                'crowd_level_code' => null,
                'crowd_level_label' => null,
                'last_updated_at' => $latestCameraHeartbeat?->toIso8601String(),
            ];
        }

        if ($latestCameraHeartbeat->diffInSeconds($now) > $staleSeconds) {
            return [
                'monitoring_status' => 'stale',
                'monitoring_label' => 'Data monitoring kedaluwarsa',
                'total_active_tables' => $totalActive > 0 ? $totalActive : null,
                'available_tables' => null,
                'occupied_tables' => null,
                'unknown_tables' => null,
                'occupancy_percentage' => null,
                'crowd_level_code' => null,
                'crowd_level_label' => null,
                'last_updated_at' => $latestCameraHeartbeat->toIso8601String(),
            ];
        }

        $currentRows = OccupancyCurrent::query()
            ->whereIn('table_id', $activeTableIds)
            ->get()
            ->keyBy('table_id');

        $occupied = 0;
        $available = 0;
        $unknown = 0;

        foreach ($activeTableIds as $tid) {
            $status = $currentRows->get($tid)?->status ?? OccupancyCurrent::STATUS_UNKNOWN;
            if ($status === OccupancyCurrent::STATUS_OCCUPIED) {
                $occupied++;
            } elseif ($status === OccupancyCurrent::STATUS_AVAILABLE) {
                $available++;
            } else {
                $unknown++;
            }
        }

        if ($totalActive === 0) {
            return [
                'monitoring_status' => 'live',
                'monitoring_label' => 'Monitoring aktif',
                'total_active_tables' => 0,
                'available_tables' => 0,
                'occupied_tables' => 0,
                'unknown_tables' => 0,
                'occupancy_percentage' => 0.0,
                'crowd_level_code' => 'quiet',
                'crowd_level_label' => 'Sepi',
                'last_updated_at' => $latestCameraHeartbeat->toIso8601String(),
            ];
        }

        $percentage = round(($occupied / $totalActive) * 100, 1);
        $crowd = $this->classifyCrowdLevel($percentage);

        return [
            'monitoring_status' => 'live',
            'monitoring_label' => 'Monitoring aktif',
            'total_active_tables' => $totalActive,
            'available_tables' => $available,
            'occupied_tables' => $occupied,
            'unknown_tables' => $unknown,
            'occupancy_percentage' => $percentage,
            'crowd_level_code' => $crowd['code'],
            'crowd_level_label' => $crowd['label'],
            'last_updated_at' => $latestCameraHeartbeat->toIso8601String(),
        ];
    }

    private function recordSnapshotIfDue(Camera $camera, Carbon $now): bool
    {
        $interval = $this->snapshotIntervalSeconds();
        $lastSnapshot = OccupancySnapshot::query()
            ->orderByDesc('recorded_at')
            ->first();

        if ($lastSnapshot && $lastSnapshot->recorded_at && $lastSnapshot->recorded_at->diffInSeconds($now) < $interval) {
            return false;
        }

        $activeTableIds = CafeTable::query()->active()->pluck('id')->all();
        $totalActive = count($activeTableIds);

        if ($totalActive === 0) {
            return false;
        }

        $currentRows = OccupancyCurrent::query()->whereIn('table_id', $activeTableIds)->get()->keyBy('table_id');
        $occupied = 0;
        $available = 0;
        $unknown = 0;

        foreach ($activeTableIds as $tid) {
            $status = $currentRows->get($tid)?->status ?? OccupancyCurrent::STATUS_UNKNOWN;
            if ($status === OccupancyCurrent::STATUS_OCCUPIED) {
                $occupied++;
            } elseif ($status === OccupancyCurrent::STATUS_AVAILABLE) {
                $available++;
            } else {
                $unknown++;
            }
        }

        $percentage = round(($occupied / $totalActive) * 100, 2);
        $crowd = $this->classifyCrowdLevel($percentage);

        OccupancySnapshot::query()->create([
            'camera_id' => $camera->id,
            'recorded_at' => $now,
            'total_active_tables' => $totalActive,
            'occupied_tables' => $occupied,
            'available_tables' => $available,
            'unknown_tables' => $unknown,
            'occupancy_percentage' => $percentage,
            'crowd_level' => $crowd['code'],
        ]);

        return true;
    }

    /**
     * Identify tables that have an active confirmed/pending reservation covering right now.
     * Kept completely separate from AI occupancy status.
     *
     * @return array<int, int>
     */
    private function currentlyReservedTableIds(): array
    {
        if (! Schema::hasTable('reservations') || ! Schema::hasTable('reservation_tables')) {
            return [];
        }

        $tz = (string) (Setting::getValue('shop_timezone', 'Asia/Jakarta') ?: 'Asia/Jakarta');
        $nowShop = Carbon::now($tz);
        $today = $nowShop->toDateString();
        $currentTime = $nowShop->format('H:i:s');

        return DB::table('reservation_tables')
            ->join('reservations', 'reservations.id', '=', 'reservation_tables.reservation_id')
            ->where('reservations.reservation_date', $today)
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
            ->where('reservations.start_time', '<=', $currentTime)
            ->where('reservations.end_time', '>', $currentTime)
            ->pluck('reservation_tables.table_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function offlineSummary(): array
    {
        return [
            'status' => 'offline',
            'label' => 'Monitoring belum aktif',
            'total_active_tables' => null,
            'available_tables' => null,
            'occupied_tables' => null,
            'unknown_tables' => null,
            'occupancy_percentage' => null,
            'crowd_level' => null,
            'crowd_level_code' => null,
            'last_updated_at' => null,
        ];
    }
}
