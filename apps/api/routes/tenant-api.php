<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\SiteController;
use Illuminate\Support\Facades\Route;

// Rotas das matrizes. Grupos em bootstrap/app.php: 'vitrine' (por host) e 'painel' (por sessão, já autenticado).
Route::prefix('api/v1')->group(function () {
    // Login fora do 'painel': ainda não há matriz na sessão.
    Route::post('auth/login', [AuthController::class, 'login'])->middleware(['web', 'throttle:login']);

    Route::middleware('painel')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });

    Route::middleware('vitrine')->prefix('vitrine')->group(function () {
        Route::get('site', SiteController::class);
    });
});
