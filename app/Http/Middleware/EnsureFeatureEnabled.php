<?php

namespace App\Http\Middleware;

use App\Support\SystemSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        if (! SystemSettings::featureEnabled($featureKey)) {
            $user = $request->user();
            $fallbackUrl = $user ? route($user->preferredHomeRoute()) : route('login');
            $previousUrl = url()->previous();
            $appUrl = rtrim((string) config('app.url'), '/');
            $redirectUrl = $fallbackUrl;

            if ($previousUrl !== $request->fullUrl() && $appUrl !== '' && str_starts_with($previousUrl, $appUrl)) {
                $redirectUrl = $previousUrl;
            }

            return redirect()->to($redirectUrl)
                ->with('error', 'Fitur itu sedang dinonaktifkan.');
        }

        return $next($request);
    }
}
