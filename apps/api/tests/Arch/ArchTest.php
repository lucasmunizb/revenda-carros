<?php

// Padrão de código: ADR 0004 e .claude/rules/arquitetura.md

arch()->preset()->php();

arch()->preset()->security();

arch('controllers não acessam o banco direto')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB')
    ->ignoring('App\Http\Controllers\Internal'); // health check sonda o banco: infraestrutura, não regra de negócio

arch('actions são finais, com handle, sem HTTP')
    ->expect('App\Actions')
    ->toBeFinal()
    ->toHaveMethod('handle')
    ->not->toUse('Illuminate\Http');

arch('sem repositories: Eloquent direto')
    ->expect('App')
    ->not->toHaveSuffix('Repository');
