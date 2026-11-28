<?php

use App\Http\Middleware\LocalPracticum;
use App\Services\PaymentUnavailable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['local.practicum' => LocalPracticum::class]);
        $middleware->prependToPriorityList(
            SubstituteBindings::class,
            LocalPracticum::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (PaymentUnavailable $e, $request) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 503)
                : response()->view('payment-error', ['message' => $e->getMessage()], 503);
        });
        $exceptions->render(function (LockTimeoutException $e, $request) {
            $message = 'Tagihan sedang diproses. Tunggu sebentar, lalu muat ulang halaman.';

            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : response()->view('payment-error', compact('message'), 503);
        });
    })->create();
