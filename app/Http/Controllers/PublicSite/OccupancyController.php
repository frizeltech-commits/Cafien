<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Services\OccupancyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class OccupancyController extends Controller
{
    public function index(OccupancyService $occupancy): Response
    {
        return Inertia::render('Public/Occupancy', [
            'initialOccupancy' => $occupancy->buildPublicState(),
        ]);
    }

    public function liveData(OccupancyService $occupancy): JsonResponse
    {
        return response()->json($occupancy->buildPublicState());
    }

    /**
     * Serve the latest privacy-blurred live room frame from cache when public live video
     * is enabled and camera heartbeat is fresh. Supports ETag / 304 Not Modified so idle
     * or unchanged frames transfer zero image bytes.
     */
    public function liveFrame(Request $request, OccupancyService $occupancy): HttpResponse
    {
        $feed = $occupancy->resolveActivePublicLiveFeed();

        if (! $feed) {
            abort(404, 'Live room video is currently offline or disabled.');
        }

        $cached = $occupancy->getCachedLiveFrame($feed['camera']->id, $feed['path']);
        if (! $cached) {
            abort(404, 'Live room video frame is not ready yet.');
        }

        $headers = [
            'ETag' => $cached['etag'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $ifNoneMatch = trim((string) $request->headers->get('If-None-Match', ''));
        if ($ifNoneMatch !== '' && $ifNoneMatch === $cached['etag']) {
            return response('', 304, $headers);
        }

        return response($cached['bytes'], 200, array_merge($headers, [
            'Content-Type' => $cached['mime'],
        ]));
    }
}
