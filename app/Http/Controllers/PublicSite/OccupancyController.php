<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Services\OccupancyService;
use Illuminate\Http\JsonResponse;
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
}
