<?php

use App\Exceptions\ProblemJson;
use App\Http\Controllers\Internal\HealthController;
use App\Http\Controllers\Internal\TlsAskController;
use App\Support\DockerSecrets;
use App\Tenancy\InitializeTenancyByVitrineHost;
use App\Tenancy\InitializeTenancyFromSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

// Docker secrets (X_FILE) antes do .env: em produção é daqui que vêm as senhas.
DockerSecrets::load();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        // /health e /internal ficam sem grupo de middleware: sem sessão/CSRF e sem matriz.
        then: function () {
            Route::get('/health', HealthController::class);   // HEALTHCHECK e uptime externo
            Route::get('/internal/tls-ask', TlsAskController::class);
            Route::group([], __DIR__.'/../routes/tenant-api.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->group('painel', ['web', InitializeTenancyFromSession::class, 'auth']);
        $middleware->group('vitrine', [InitializeTenancyByVitrineHost::class, SubstituteBindings::class]);
        // A matriz tem de estar escolhida antes de autenticar e de resolver model binding.
        foreach ([InitializeTenancyFromSession::class, InitializeTenancyByVitrineHost::class] as $tenancy) {
            $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: $tenancy);
        }
        $middleware->redirectGuestsTo(fn () => null);   // API: sem tela de login para redirecionar
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API pura: erro nunca vira página HTML.
        $exceptions->shouldRenderJsonWhen(fn () => true);
        $exceptions->render(fn (Throwable $e, Request $request) => ProblemJson::render($e));
    })->create();
