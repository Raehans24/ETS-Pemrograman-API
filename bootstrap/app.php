<?php

use App\Exceptions\ApiExceptionHandler;
use App\Http\Middleware\ActivityLogMiddleware;
use App\Http\Middleware\ApiKeyMiddleware;
use App\Http\Middleware\JwtMiddleware;
use App\Http\Middleware\OpenTelemetryMiddleware;
use App\Http\Middleware\RoleMiddleware;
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
        $middleware->append(OpenTelemetryMiddleware::class);

        $middleware->alias([
            'otel' => OpenTelemetryMiddleware::class,
            'api.key' => ApiKeyMiddleware::class,
            'jwt.auth' => JwtMiddleware::class,
            'role' => RoleMiddleware::class,
            'activity.log' => ActivityLogMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        ApiExceptionHandler::register($exceptions);
    })->create();
