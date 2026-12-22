<?php

use App\Http\Middleware\SetLocale;
use App\Services\Cutting\Exceptions\CuttingException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First, so that validation errors and refusals further down are already in the client's language.
        $middleware->api(prepend: [SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Business-rule errors from the (framework-free) cutting service become 422 responses,
        // in the same shape as Laravel validation errors so clients handle both the same way.
        // The service only names the message; this is where it gets its language.
        $exceptions->render(function (CuttingException $e) {
            $message = __("messages.{$e->key}", $e->params);

            return response()->json(['message' => $message, 'errors' => ['items' => [$message]]], 422);
        });
    })->create();
