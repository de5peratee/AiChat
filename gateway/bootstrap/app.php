<?php

use App\Http\Middleware\AuthIntrospect;
use App\Http\Middleware\RequestId;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.introspect' => AuthIntrospect::class,
        ]);
        // Request-Id на все API-ответы + CORS по config/cors.php
        $middleware->api(prepend: [RequestId::class]);
        $middleware->api(append: [HandleCors::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API всегда отвечает JSON (а не HTML-страницей 404)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Not found.'], 404);
            }
        });
    })->create();
