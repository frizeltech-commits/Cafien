<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use App\Models\TableRegion;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TableRegionController extends Controller
{
    public function store(Request $request, Camera $camera): RedirectResponse
    {
        $validated = $this->validateRegionPayload($request, $camera);

        $normalized = TableRegion::normalizePoints($validated['polygon_points']);
        $this->assertValidPolygonArea($normalized);

        $region = TableRegion::query()->create([
            'camera_id' => $camera->id,
            'table_id' => (int) $validated['table_id'],
            'polygon_points' => $normalized,
            'label' => isset($validated['label']) && trim((string) $validated['label']) !== ''
                ? trim((string) $validated['label'])
                : null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        ActivityLogger::record(
            $request->user(),
            'roi.created',
            "Mapped ROI polygon for table #{$region->table_id} on camera \"{$camera->name}\".",
            $region
        );

        return redirect()
            ->route('manage.cameras.index', ['camera_id' => $camera->id])
            ->with('status', 'Table ROI polygon saved.');
    }

    public function update(Request $request, TableRegion $region): RedirectResponse
    {
        $camera = $region->camera;
        $validated = $this->validateRegionPayload($request, $camera, $region->id);

        $normalized = TableRegion::normalizePoints($validated['polygon_points']);
        $this->assertValidPolygonArea($normalized);

        $region->update([
            'table_id' => (int) $validated['table_id'],
            'polygon_points' => $normalized,
            'label' => isset($validated['label']) && trim((string) $validated['label']) !== ''
                ? trim((string) $validated['label'])
                : null,
            'is_active' => (bool) ($validated['is_active'] ?? $region->is_active),
        ]);

        return redirect()
            ->route('manage.cameras.index', ['camera_id' => $camera->id])
            ->with('status', 'Table ROI polygon updated.');
    }

    public function destroy(TableRegion $region): RedirectResponse
    {
        $cameraId = $region->camera_id;
        $region->delete();

        return redirect()
            ->route('manage.cameras.index', ['camera_id' => $cameraId])
            ->with('status', 'Table ROI mapping removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRegionPayload(Request $request, Camera $camera, ?int $ignoreRegionId = null): array
    {
        $uniqueTableRule = Rule::unique('table_regions', 'table_id')
            ->where(fn ($query) => $query->where('camera_id', $camera->id));

        if ($ignoreRegionId !== null) {
            $uniqueTableRule->ignore($ignoreRegionId);
        }

        return $request->validate([
            'table_id' => ['required', 'integer', 'exists:tables,id', $uniqueTableRule],
            'label' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
            'polygon_points' => [
                'required',
                'array',
                'min:'.TableRegion::MIN_POINTS,
                'max:'.TableRegion::MAX_POINTS,
            ],
            'polygon_points.*.x' => ['required', 'numeric', 'between:0,1'],
            'polygon_points.*.y' => ['required', 'numeric', 'between:0,1'],
        ], [
            'table_id.unique' => 'This table already has an ROI mapped on this camera.',
            'polygon_points.min' => 'A valid ROI polygon requires at least '.TableRegion::MIN_POINTS.' vertices.',
            'polygon_points.*.x.between' => 'Normalized X coordinates must be between 0 and 1.',
            'polygon_points.*.y.between' => 'Normalized Y coordinates must be between 0 and 1.',
        ]);
    }

    /**
     * @param  array<int, array{x: float, y: float}>  $points
     *
     * @throws ValidationException
     */
    private function assertValidPolygonArea(array $points): void
    {
        $area = TableRegion::computePolygonArea($points);

        if ($area < TableRegion::MIN_NORMALIZED_AREA) {
            throw ValidationException::withMessages([
                'polygon_points' => 'Polygon area is too small or collinear. Draw a distinct area covering the table.',
            ]);
        }
    }
}
