<?php

use Tests\Support\CleansTenants;

uses(CleansTenants::class);

beforeEach(function () {
    config(['tenancy.internal_cidrs' => ['127.0.0.0/8']]);
    createTenant('lojaa');
});

function tlsAsk(string $domain, string $ip = '127.0.0.1')
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->get('/internal/tls-ask?domain='.urlencode($domain));
}

it('autoriza certificado só para domínio cadastrado', function () {
    tlsAsk('lojaa.localhost')->assertOk();
    tlsAsk('LOJAA.localhost.')->assertOk();
    tlsAsk('outro.com')->assertNotFound();
    tlsAsk('')->assertNotFound();
});

it('recusa quem não é da rede interna, sem revelar se o domínio existe', function () {
    tlsAsk('lojaa.localhost', '203.0.113.9')->assertForbidden();
    tlsAsk('outro.com', '203.0.113.9')->assertForbidden();
});
