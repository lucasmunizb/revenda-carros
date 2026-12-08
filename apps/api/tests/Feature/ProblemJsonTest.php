<?php

use Illuminate\Support\Facades\Route;

it('renders api errors as problem+json', function () {
    $this->getJson('/api/v1/nao-existe')->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status'])
        ->assertJsonPath('status', 404);
});

it('includes field errors on 422', function () {
    Route::post('/api/v1/_probe', fn () => request()->validate(['name' => 'required']));

    $this->postJson('/api/v1/_probe', [])->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonStructure(['type', 'title', 'status', 'errors' => ['name']]);
});

it('hides internals on 500 outside debug', function () {
    config(['app.debug' => false]);
    Route::get('/api/v1/_boom', fn () => throw new RuntimeException('segredo interno'));

    $this->getJson('/api/v1/_boom')->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertDontSee('segredo interno');
});
