<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Services\OccupancyService;
use App\Support\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringController extends Controller
{
    public function index(Request $request, OccupancyService $occupancy): Response
    {
        return Inertia::render('Manage/Monitoring/Index', [
            'initialMonitoring' => $occupancy->buildAdminMonitoringState(),
            'canConfigureCameras' => (bool) $request->user()?->hasRole([UserRole::OWNER, UserRole::ADMIN]),
        ]);
    }

    public function liveData(OccupancyService $occupancy): JsonResponse
    {
        return response()->json($occupancy->buildAdminMonitoringState());
    }
}
