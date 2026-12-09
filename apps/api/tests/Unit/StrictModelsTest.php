<?php

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

afterEach(fn () => AppServiceProvider::configureModels(false));

it('makes models strict outside production', function () {
    AppServiceProvider::configureModels(false);

    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue();
});

it('logs lazy loading in production instead of throwing', function () {
    Log::spy();
    AppServiceProvider::configureModels(true);

    $callback = (new ReflectionProperty(Model::class, 'lazyLoadingViolationCallback'))->getValue();
    $callback(new User, 'posts');

    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeFalse();
    Log::shouldHaveReceived('warning')->with('lazy loading', ['model' => User::class, 'relation' => 'posts']);
});
