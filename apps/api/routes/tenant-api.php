<?php

use App\Http\Controllers\Api\V1\SiteController;
use Illuminate\Support\Facades\Route;

// Rotas das matrizes. Grupos em bootstrap/app.php: 'vitrine' (por host) e 'painel' (por sessão, já autenticado).
Route::prefix('api/v1')->group(function () {
    Route::middleware('vitrine')->prefix('vitrine')->group(function () {
        Route::get('site', SiteController::class);
    });
});
