<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'permission' => \App\Http\Middleware\EnsurePermission::class,
            'feature' => \App\Http\Middleware\EnsureFeatureEnabled::class,
            'onboarding' => \App\Http\Middleware\EnsureOnboardingComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => '404 Halaman tidak ditemukan.',
                ], 404);
            }

            return response()->view('errors.404', [
                'judul' => '404 Halaman Tidak Ditemukan',
            ], 404);
        });

        $exceptions->render(function (MethodNotAllowedHttpException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => '404 Halaman tidak ditemukan.',
                ], 404);
            }

            return response()->view('errors.404', [
                'judul' => '404 Halaman Tidak Ditemukan',
            ], 404);
        });

        $exceptions->render(function (TokenMismatchException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi habis. Muat ulang lalu coba lagi.',
                ], 419);
            }

            return redirect()->route('login')->withErrors([
                'login' => 'Sesi habis. Silakan login lagi.',
            ]);
        });
    })->create();
