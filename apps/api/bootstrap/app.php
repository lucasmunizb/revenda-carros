<?php

use App\Exceptions\ProblemJson;
use App\Http\Controllers\Internal\HealthController;
use App\Support\DockerSecrets;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Docker secrets (X_FILE) antes do .env: em produção é daqui que vêm as senhas.
DockerSecrets::load();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // Fora do grupo web: sem sessão/CSRF. Usado pelo HEALTHCHECK e pelo uptime externo.
        then: fn () => Route::get('/health', HealthController::class),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(fn (Throwable $e, Request $request) => ProblemJson::render($e, $request));
    })->create();
