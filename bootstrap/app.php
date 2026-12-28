<?php

use App\Exceptions\StokTidakCukupException;
use App\Http\Middleware\CekPeran;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Pemakaian: ->middleware('peran:pemilik')
        $middleware->alias(['peran' => CekPeran::class]);

        // Di hosting (Railway dll.) aplikasi berada di balik proxy HTTPS: percayai header X-Forwarded-*
        $middleware->trustProxies(at: '*');

        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Semua error API memakai format { success, message, data/errors }
        $exceptions->render(function (StokTidakCukupException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['status' => 'error', 'success' => false, 'message' => $e->getMessage()], 422);
            }
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error', 'success' => false,
                    'message' => 'Data yang dikirim belum benar.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['status' => 'error', 'success' => false, 'message' => 'Sesi berakhir. Silakan masuk lagi.'], 401);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['status' => 'error', 'success' => false, 'message' => 'Data tidak ditemukan.'], 404);
            }
        });
    })->create();
