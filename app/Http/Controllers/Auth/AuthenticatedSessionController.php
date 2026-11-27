<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'canRegister' => Route::has('register'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        $intended = $this->resolveSafeIntendedUrl($request, $user);

        if ($intended !== null) {
            return redirect()->to($intended);
        }

        return redirect()->route($user->dashboardRouteName());
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }

    /**
     * Validate and sanitize the intended redirect URL to prevent open redirects
     * and unauthorized cross-role landing after login.
     */
    private function resolveSafeIntendedUrl(Request $request, User $user): ?string
    {
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return null;
        }

        $trimmed = trim($intended);

        // Reject protocol-relative URLs such as "//evil.example".
        if (str_starts_with($trimmed, '//')) {
            return null;
        }

        $parsed = parse_url($trimmed);

        if ($parsed === false) {
            return null;
        }

        // Reject external origins or non-HTTP(S) schemes.
        if (isset($parsed['scheme']) && ! in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return null;
        }

        if (isset($parsed['host'])) {
            $requestHost = strtolower($request->getHost());
            $intendedHost = strtolower($parsed['host']);

            if ($intendedHost !== $requestHost) {
                return null;
            }
        }

        $path = $parsed['path'] ?? '/';

        if (! $user->canAccessIntendedPath($path)) {
            return null;
        }

        $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';

        return '/'.ltrim($path, '/').$query;
    }
}
