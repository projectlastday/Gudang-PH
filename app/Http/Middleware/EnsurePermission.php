<?php

namespace App\Http\Middleware;

use App\Support\SystemSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        foreach ($permissions as $permission) {
            $anyGroup = array_values(array_filter(array_map('trim', explode('|', (string) $permission))));

            $allowed = empty($anyGroup)
                ? SystemSettings::userCan($user, (string) $permission)
                : collect($anyGroup)->contains(fn ($perm) => SystemSettings::userCan($user, $perm));

            if (! $allowed) {
                $fallbackUrl = route($user->preferredHomeRoute());

                $referer = $request->headers->get('referer');
                $appUrl = rtrim((string) config('app.url'), '/');
                $redirectUrl = $fallbackUrl;

                if ($referer && $appUrl !== '' && str_starts_with($referer, $appUrl) && ! str_contains($referer, $request->path())) {
                    $redirectUrl = $referer;
                }

                return redirect()->to($redirectUrl)->with('error', 'Anda tidak punya hak akses untuk tindakan itu.');
            }
        }

        return $next($request);
    }
}
