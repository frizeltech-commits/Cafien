<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use App\Models\OccupancyCurrent;
use App\Models\TableRegion;
use App\Services\OccupancyService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class InternalAiController extends Controller
{
    public function cameraConfig(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'camera_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $cameraQuery = Camera::query()->where('is_active', true);

        $camera = isset($validated['camera_id'])
            ? $cameraQuery->where('id', (int) $validated['camera_id'])->first()
            : $cameraQuery->orderBy('id')->first();

        if (! $camera) {
            return response()->json([
                'message' => 'Active camera configuration not found.',
            ], 404);
        }

        $regions = $camera->regions()
            ->with('table:id,table_number,operational_status')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (TableRegion $region) => [
                'region_id' => $region->id,
                'table_id' => $region->table_id,
                'table_number' => $region->table?->table_number,
                'label' => $region->label ?: $region->table?->table_number,
                'is_active' => $region->is_active,
                'polygon_points' => $region->polygon_points ?? [],
            ])
            ->values()
            ->all();

        return response()->json([
            'camera_id' => $camera->id,
            'camera_name' => $camera->name,
            'source_type' => $camera->source_type,
            'source_path' => $camera->source_path,
            'frame_width' => $camera->frame_width,
            'frame_height' => $camera->frame_height,
            'coordinate_system' => 'normalized_0_1',
            'regions' => $regions,
        ]);
    }

    public function updateCameraStatus(Request $request, OccupancyService $occupancy): JsonResponse
    {
        $validated = $request->validate([
            'camera_id' => ['required', 'integer', 'exists:cameras,id'],
            'status' => ['required', Rule::in(Camera::STATUSES)],
            'error' => ['nullable', 'string', 'max:1000'],
            'source_timestamp' => ['nullable', 'date'],
        ]);

        $camera = Camera::query()->findOrFail((int) $validated['camera_id']);
        $sourceTimestamp = isset($validated['source_timestamp'])
            ? Carbon::parse($validated['source_timestamp'])
            : null;

        $occupancy->updateCameraStatus(
            $camera,
            $validated['status'],
            $validated['error'] ?? null,
            $sourceTimestamp
        );

        Log::info('Cafien AI camera status updated', [
            'camera_id' => $camera->id,
            'status' => $validated['status'],
        ]);

        return response()->json([
            'ok' => true,
            'camera_id' => $camera->id,
            'status' => $camera->fresh()->status,
            'last_processed_at' => $camera->fresh()->last_processed_at?->toIso8601String(),
        ]);
    }

    public function storeOccupancy(Request $request, OccupancyService $occupancy): JsonResponse
    {
        $validated = $request->validate([
            'camera_id' => ['required', 'integer', 'exists:cameras,id'],
            'source_timestamp' => ['required', 'date'],
            'tables' => ['required', 'array', 'min:1', 'max:100'],
            'tables.*.table_id' => ['required', 'integer', 'distinct', 'exists:tables,id'],
            'tables.*.status' => ['required', Rule::in(OccupancyCurrent::STATUSES)],
            'tables.*.confidence' => ['nullable', 'numeric', 'between:0,1'],
        ]);

        $camera = Camera::query()->findOrFail((int) $validated['camera_id']);
        $sourceTimestamp = Carbon::parse($validated['source_timestamp']);

        $result = $occupancy->ingestBatch($camera, $sourceTimestamp, $validated['tables']);

        Log::info('Cafien AI occupancy batch ingested', [
            'camera_id' => $camera->id,
            'updated' => $result['updated'],
            'logged_changes' => $result['logged_changes'],
            'ignored_out_of_order' => $result['ignored_out_of_order'],
        ]);

        return response()->json([
            'ok' => true,
            'camera_id' => $camera->id,
            'result' => $result,
            'summary' => $occupancy->summary(),
        ]);
    }

    /**
     * Receive a privacy-blurred real-time live frame JPEG from the Python AI worker.
     * Overwrites a single file per camera so disk usage stays bounded.
     */
    public function storeLiveFrame(Request $request, OccupancyService $occupancy): JsonResponse
    {
        $validated = $request->validate([
            'camera_id' => ['required', 'integer', 'exists:cameras,id'],
            'frame' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,webp',
                'mimetypes:image/jpeg,image/webp',
                'max:1024',
            ],
        ]);

        $camera = Camera::query()->findOrFail((int) $validated['camera_id']);
        if (! $camera->is_active) {
            return response()->json(['message' => 'Camera is inactive.'], 422);
        }

        $bytes = file_get_contents($request->file('frame')->getRealPath());
        if ($bytes === false) {
            return response()->json(['message' => 'Unable to read uploaded live frame.'], 422);
        }

        $mime = (string) ($request->file('frame')->getMimeType() ?: 'image/jpeg');
        $etag = $occupancy->storeLiveFramePayload($camera, $bytes, $mime);

        return response()->json([
            'ok' => true,
            'camera_id' => $camera->id,
            'etag' => $etag,
            'updated_at' => now()->toIso8601String(),
        ]);
    }
}
