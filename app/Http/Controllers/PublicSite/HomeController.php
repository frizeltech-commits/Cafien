<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Services\OccupancyService;
use App\Services\PublicSiteService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(PublicSiteService $site, OccupancyService $occupancy): Response
    {
        $publicOccupancy = $occupancy->buildPublicState();

        return Inertia::render('Public/Home', [
            'settings' => $site->settings(),
            'operatingHours' => $site->operatingHours(),
            'featuredProducts' => $site->featuredProducts(6),
            'galleries' => $site->galleries(4),
            'occupancySummary' => $publicOccupancy['summary'],
            'initialOccupancy' => $publicOccupancy,
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }
}
