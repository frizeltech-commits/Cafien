<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use App\Models\Camera;
use App\Models\TableRegion;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CameraController extends Controller
{
    public function index(Request $request): Response
    {
        $cameras = Camera::query()
            ->withCount([
                'regions',
                'regions as active_regions_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->orderBy('id')
            ->get();

        $requestedCameraId = (int) $request->query('camera_id', 0);
        $selectedCamera = $requestedCameraId > 0
            ? $cameras->firstWhere('id', $requestedCameraId)
            : $cameras->first();

        if (! $selectedCamera && $cameras->isNotEmpty()) {
            $selectedCamera = $cameras->first();
        }

        $regions = [];
        if ($selectedCamera) {
            $regions = TableRegion::query()
                ->with('table:id,table_number,capacity,location,operational_status')
                ->where('camera_id', $selectedCamera->id)
                ->orderBy('id')
                ->get()
                ->map(fn (TableRegion $region) => [
                    'id' => $region->id,
                    'camera_id' => $region->camera_id,
                    'table_id' => $region->table_id,
                    'label' => $region->label,
                    'polygon_points' => $region->polygon_points ?? [],
                    'is_active' => $region->is_active,
                    'updated_at' => $region->updated_at?->toIso8601String(),
                    'table' => $region->table ? [
                        'id' => $region->table->id,
                        'table_number' => $region->table->table_number,
                        'capacity' => $region->table->capacity,
                        'location' => $region->table->location,
                        'operational_status' => $region->table->operational_status,
                    ] : null,
                ])
                ->values()
                ->all();
        }

        $tables = CafeTable::query()
            ->ordered()
            ->get(['id', 'table_number', 'capacity', 'location', 'operational_status'])
            ->map(fn (CafeTable $table) => [
                'id' => $table->id,
                'table_number' => $table->table_number,
                'capacity' => $table->capacity,
                'location' => $table->location,
                'operational_status' => $table->operational_status,
            ])
            ->values()
            ->all();

        return Inertia::render('Manage/Cameras/Index', [
            'cameras' => $cameras->map(fn (Camera $camera) => $this->formatCamera($camera))->values()->all(),
            'selectedCameraId' => $selectedCamera?->id,
            'regions' => $regions,
            'tables' => $tables,
            'coordinateSystem' => [
                'mode' => 'normalized',
                'range' => [0, 1],
                'min_points' => TableRegion::MIN_POINTS,
                'max_points' => TableRegion::MAX_POINTS,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCameraPayload($request);

        $previewMeta = $this->storePrivatePreviewIfPresent($request);

        $camera = Camera::query()->create([
            'name' => trim($validated['name']),
            'source_type' => $validated['source_type'],
            'source_path' => trim($validated['source_path']),
            'preview_image_path' => $previewMeta['path'],
            'frame_width' => $previewMeta['width'],
            'frame_height' => $previewMeta['height'],
            'status' => Camera::STATUS_OFFLINE,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        ActivityLogger::record($request->user(), 'camera.created', "Registered camera \"{$camera->name}\".", $camera);

        return redirect()
            ->route('manage.cameras.index', ['camera_id' => $camera->id])
            ->with('status', "Camera \"{$camera->name}\" registered. Upload a real frame preview to map table ROIs.");
    }

    public function update(Request $request, Camera $camera): RedirectResponse
    {
        $validated = $this->validateCameraPayload($request);

        $updateData = [
            'name' => trim($validated['name']),
            'source_type' => $validated['source_type'],
            'source_path' => trim($validated['source_path']),
            'is_active' => (bool) ($validated['is_active'] ?? $camera->is_active),
        ];

        if ($request->hasFile('preview_image')) {
            $this->deleteStoredPreview($camera->preview_image_path);
            $previewMeta = $this->storePrivatePreviewIfPresent($request);
            $updateData['preview_image_path'] = $previewMeta['path'];
            $updateData['frame_width'] = $previewMeta['width'];
            $updateData['frame_height'] = $previewMeta['height'];
        }

        $camera->update($updateData);

        ActivityLogger::record($request->user(), 'camera.updated', "Updated camera \"{$camera->name}\".", $camera);

        return redirect()
            ->route('manage.cameras.index', ['camera_id' => $camera->id])
            ->with('status', "Camera \"{$camera->name}\" updated.");
    }

    public function uploadPreview(Request $request, Camera $camera): RedirectResponse
    {
        $request->validate([
            'preview_image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
            ],
        ]);

        $this->deleteStoredPreview($camera->preview_image_path);
        $previewMeta = $this->storePrivatePreviewIfPresent($request);

        $camera->update([
            'preview_image_path' => $previewMeta['path'],
            'frame_width' => $previewMeta['width'],
            'frame_height' => $previewMeta['height'],
        ]);

        return redirect()
            ->route('manage.cameras.index', ['camera_id' => $camera->id])
            ->with('status', 'Calibration frame preview updated.');
    }

    /**
     * Stream the private calibration preview frame strictly to authorized Owner/Admin users.
     */
    public function preview(Camera $camera): HttpResponse
    {
        if (! $camera->hasPreviewImage()) {
            abort(404, 'No calibration preview frame uploaded for this camera.');
        }

        $path = (string) $camera->preview_image_path;
        $mime = Storage::disk('local')->mimeType($path) ?: 'image/jpeg';
        $contents = Storage::disk('local')->get($path);

        return response($contents, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Export normalized ROI JSON for local Python AI standalone calibration checks.
     */
    public function exportRois(Camera $camera): JsonResponse
    {
        $regions = $camera->regions()
            ->with('table:id,table_number,operational_status')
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
            'coordinate_system' => 'normalized_0_1',
            'frame_width' => $camera->frame_width,
            'frame_height' => $camera->frame_height,
            'regions' => $regions,
        ]);
    }

    public function destroy(Camera $camera): RedirectResponse
    {
        $name = $camera->name;
        $this->deleteStoredPreview($camera->preview_image_path);
        $camera->delete();

        return redirect()
            ->route('manage.cameras.index')
            ->with('status', "Camera \"{$name}\" and its ROI mappings were deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCameraPayload(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'source_type' => ['required', Rule::in(Camera::SOURCE_TYPES)],
            'source_path' => [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed)) {
                        $fail('Source path contains invalid control characters.');

                        return;
                    }

                    if ($request->input('source_type') === Camera::SOURCE_RTSP
                        && ! preg_match('#^rtsps?://#i', $trimmed)) {
                        $fail('RTSP source path must start with rtsp:// or rtsps://.');
                    }
                },
            ],
            'is_active' => ['nullable', 'boolean'],
            'preview_image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
            ],
        ]);

        return $validated;
    }

    /**
     * @return array{path: ?string, width: ?int, height: ?int}
     */
    private function storePrivatePreviewIfPresent(Request $request): array
    {
        if (! $request->hasFile('preview_image')) {
            return ['path' => null, 'width' => null, 'height' => null];
        }

        /** @var UploadedFile $file */
        $file = $request->file('preview_image');
        $dimensions = @getimagesize($file->getRealPath());
        $width = is_array($dimensions) && isset($dimensions[0]) ? (int) $dimensions[0] : null;
        $height = is_array($dimensions) && isset($dimensions[1]) ? (int) $dimensions[1] : null;

        $storedPath = $file->store('camera-previews', 'local');

        return [
            'path' => $storedPath,
            'width' => $width,
            'height' => $height,
        ];
    }

    private function deleteStoredPreview(?string $path): void
    {
        if ($path && str_starts_with($path, 'camera-previews/')) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCamera(Camera $camera): array
    {
        $hasPreview = $camera->hasPreviewImage();

        return [
            'id' => $camera->id,
            'name' => $camera->name,
            'source_type' => $camera->source_type,
            'source_path_masked' => $camera->maskedSourcePath(),
            'status' => $camera->status,
            'is_active' => $camera->is_active,
            'has_preview' => $hasPreview,
            'preview_url' => $hasPreview
                ? route('manage.cameras.preview.show', [
                    'camera' => $camera->id,
                    'v' => $camera->updated_at?->timestamp ?? 1,
                ])
                : null,
            'frame_width' => $camera->frame_width,
            'frame_height' => $camera->frame_height,
            'regions_count' => (int) ($camera->regions_count ?? 0),
            'active_regions_count' => (int) ($camera->active_regions_count ?? 0),
            'last_processed_at' => $camera->last_processed_at?->toIso8601String(),
            'last_error' => $camera->last_error,
        ];
    }
}
