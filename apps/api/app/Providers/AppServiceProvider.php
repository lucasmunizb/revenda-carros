<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        self::configureModels($this->app->isProduction());

        // Roda antes do controller: o contador fica no cache central, e não no da matriz.
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');

            // Por e-mail e, contra quem testa muitos e-mails, por IP. Tentativa barrada não conta em nenhum.
            return [
                Limit::perMinute(5)->by($request->ip().'|'.(is_string($email) ? mb_strtolower(trim($email)) : '')),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });
    }

    /**
     * N+1 e atributo inexistente quebram o teste; em produção o N+1 vira log, não erro 500 (ADR 0004).
     */
    public static function configureModels(bool $production): void
    {
        Model::shouldBeStrict(! $production);

        if ($production) {
            Model::preventLazyLoading();
            Model::handleLazyLoadingViolationUsing(
                fn (Model $model, string $relation) => Log::warning('lazy loading', ['model' => $model::class, 'relation' => $relation])
            );
        } else {
            Model::handleLazyLoadingViolationUsing(null);
        }
    }
}
