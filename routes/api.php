<?php

use App\Http\Controllers\Api\InternalAiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Internal Service-to-Service Endpoints for Cafien Python AI Worker
Route::prefix('internal')
    ->name('api.internal.')
    ->middleware(['internal.ai', 'throttle:internal-ai'])
    ->group(function () {
        Route::get('/camera-config', [InternalAiController::class, 'cameraConfig'])
            ->name('camera-config');
        Route::post('/camera-status', [InternalAiController::class, 'updateCameraStatus'])
            ->name('camera-status');
        Route::post('/occupancy', [InternalAiController::class, 'storeOccupancy'])
            ->name('occupancy');
        Route::post('/live-frame', [InternalAiController::class, 'storeLiveFrame'])
            ->name('live-frame');
    });
