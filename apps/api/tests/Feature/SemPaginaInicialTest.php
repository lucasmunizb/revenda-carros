<?php

it('não serve a página de boas-vindas do framework', function () {
    $this->get('/')->assertNotFound();
});
