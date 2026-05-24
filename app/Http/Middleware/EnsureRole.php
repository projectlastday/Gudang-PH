<?php

namespace App\Http\Middleware;

use App\Support\SystemRoleRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        if (! in_array(SystemRoleRegistry::keyForName($user->role?->name), $roles, true)) {
            $fallbackUrl = route($user->preferredHomeRoute());

            $referer = $request->headers->get('referer');
            $redirectUrl = $referer && ! str_contains($referer, $request->path())
                ? $referer
                : $fallbackUrl;

            return redirect()->to($redirectUrl)->with('error', 'Anda tidak punya akses ke halaman itu.');
        }

        return $next($request);
    }
}
