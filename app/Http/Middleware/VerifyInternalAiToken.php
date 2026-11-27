<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyInternalAiToken
{
    /**
     * Authenticate service-to-service requests from the Python AI worker using an environment token.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = trim((string) config('services.ai.token', ''));

        if ($configuredToken === '') {
            return response()->json([
                'message' => 'Internal AI API token is not configured on this server.',
            ], 503);
        }

        $providedToken = $request->bearerToken() ?: (string) $request->header('X-Internal-Token', '');

        if ($providedToken === '' || ! hash_equals($configuredToken, $providedToken)) {
            return response()->json([
                'message' => 'Unauthorized internal AI service request.',
            ], 401);
        }

        return $next($request);
    }
}
