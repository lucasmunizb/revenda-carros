# Exemplo vivo de TDD: `GET /health`

Copie este ciclo em toda mudança. Comandos rodam no container: `docker compose run --rm api composer test`.

## 1. RED: o teste descreve o comportamento
`apps/api/tests/Feature/HealthTest.php`:
```php
it('reports ok when db and redis respond', function () {
    $this->getJson('/health')->assertOk()
        ->assertExactJson(['status' => 'ok', 'checks' => ['db' => 'ok', 'redis' => 'ok']]);
});
it('returns 503 naming the failed check', function () {
    config(['database.connections.mysql.port' => 1]); DB::purge('mysql');
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.db', 'fail');
});
```
Rodou e **falhou pelo motivo certo**: `Expected response status code [200] but received 404.`
(Falhar por erro de sintaxe ou import não conta como RED.)

## 2. GREEN: código mínimo
`app/Http/Controllers/Internal/HealthController.php`: cada check (`DB::select('select 1')`,
`Redis::ping()`) num try/catch que devolve `ok`/`fail`; 503 se algum falhou.
Rota em `bootstrap/app.php` → `withRouting(then: ...)`, fora do grupo `web` (sem sessão/CSRF).
Rodou: `5 passed`.

## 3. REFACTOR: limpar sem mudar comportamento
`composer lint` (Pint) e `composer analyse` (Larastan nível 6) limpos; `composer test` de novo verde.

## Regras que este exemplo mostra
- O teste nasce antes do código e não é ajustado para caber na implementação.
- Testar também o caminho de falha (503), não só o feliz.
- Banco e Redis reais do compose nos testes (banco `testing`), nada de SQLite.
