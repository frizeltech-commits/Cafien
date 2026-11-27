<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Services\PublicSiteService;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    public function __invoke(PublicSiteService $site): Response
    {
        return Inertia::render('Public/About', [
            'settings' => $site->settings(),
            'operatingHours' => $site->operatingHours(),
            'galleries' => $site->galleries(6),
        ]);
    }
}
