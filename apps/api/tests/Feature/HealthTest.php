<?php

use Illuminate\Support\Facades\DB;

it('reports ok when db and redis respond', function () {
    $this->getJson('/health')->assertOk()
        ->assertExactJson(['status' => 'ok', 'checks' => ['db' => 'ok', 'redis' => 'ok']]);
});

it('returns 503 naming the failed check', function () {
    config(['database.connections.mysql.port' => 1]);
    DB::purge('mysql');

    $this->getJson('/health')->assertStatus(503)
        ->assertJsonPath('status', 'fail')
        ->assertJsonPath('checks.db', 'fail')
        ->assertJsonPath('checks.redis', 'ok');
});
