<?php

it('responde em JSON também fora de /api (API pura, sem páginas HTML)', function () {
    $this->get('/')->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json');
});
