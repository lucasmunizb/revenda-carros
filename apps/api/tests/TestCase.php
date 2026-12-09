<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    // RefreshDatabase apaga o banco: recusa antes dele se não for o de testes.
    protected function setUpTraits()
    {
        $banco = config('database.connections.'.config('database.default').'.database');

        if ($banco !== 'testing') {
            throw new RuntimeException("Testes só rodam no banco `testing`, não em `{$banco}`.");
        }

        return parent::setUpTraits();
    }
}
