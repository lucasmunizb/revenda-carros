# Revenda de Carros — Fatia 1 — Plano de implementação

> **Para agentes:** SUB-SKILL OBRIGATÓRIA: use superpowers:subagent-driven-development (recomendado) ou superpowers:executing-plans para executar tarefa a tarefa. Passos com checkbox (`- [ ]`).

**Objetivo:** entregar a fatia 1 do SaaS: revenda criada por comando com schema e usuário MySQL próprios, painel com login, filiais/garagem, estoque com FIPE e fotos, vitrine SSR com tempo real, lead com LGPD e domínio próprio com TLS sob demanda.

**Arquitetura:** monorepo (`apps/api` Laravel 13, `apps/web` workspace Angular 22 com `vitrine` SSR e `painel` SPA, `infra/` Caddy). Tenancy por `stancl/tenancy` 3.10.1, um schema + um usuário MySQL por matriz. Tudo é servido **na mesma origem**: cada host (vitrine da revenda ou `painel.*`) encaminha `/api/*`, `/broadcasting/auth` e `/app` (Reverb) pelo Caddy, o que elimina CORS e cookies entre domínios.

**Stack:** PHP 8.4, Laravel 13, Pest, Sanctum (SPA por cookie), Reverb + Echo, `stancl/tenancy` 3.10.1, `intervention/image` 3, MySQL 8.4, Redis 7, Angular 22 (Vitest), Playwright, k6, Caddy 2.

**Spec:** `docs/superpowers/specs/2026-12-07-revenda-carros-design.md` · ADRs `docs/adr/0001..0003` · escala `docs/SCALE.md`

## Divisão com o bootstrap
- **Parte A (tarefas 1–3)** = Fase 3 do `iniciar-projeto` (esqueleto, `/health`, exemplo TDD, tokens). Roda agora.
- **Parte B (tarefas 4–16)** = features da fatia. Roda **depois** do bootstrap (fases 4–7), já com hooks, CI e staging de pé.

## Restrições globais
- Versões: Laravel 13 / PHP 8.4 / Angular 22 / stancl/tenancy **3.10.1** (não usar v4) / MySQL 8.4 / Redis 7 / Node LTS exigido pelo Angular 22 (conferir no scaffold).
- TDD estrito: teste vermelho → código mínimo → verde → refactor. Nenhuma implementação antes do teste.
- **O agente nunca commita.** Todo passo "Commit" = entregar ao usuário um `git add <arquivo>` por linha + `git commit -m "..."`, sem atribuição de IA.
- API REST em `/api/v1`, erros em `application/problem+json` (`type`, `title`, `status`, `detail`, `errors` em 422).
- Dinheiro em **centavos inteiros** (`price_cents`); km inteiro. Nunca float.
- Nenhum dado pessoal (nome, telefone, e-mail, CPF, placa+dono) em log. Dado de proprietário da consulta por placa é descartado antes de qualquer persistência.
- O usuário MySQL do tenant só enxerga o próprio schema → **nada de join com o central**; o veículo guarda nomes FIPE denormalizados.
- Cache e chaves Redis sempre prefixados pelo tenant: `t:{tenant_id}:...`.
- Cookie de sessão: `httpOnly`, `Secure`, `SameSite=Lax`, host-only em `painel.*`. Sem token em `localStorage`.
- Front: tokens antes de telas, 375 px primeiro, estados loading/vazio/erro em toda lista, sem hex inline.
- Config de ferramenta (Caddyfile, Reverb, Sanctum, tenancy, Playwright, k6) escrita só depois de conferir a doc oficial; o passo diz o que foi conferido.

## Decisões deste plano (desvios ou detalhes da spec — o usuário pode corrigir)
1. **Mesma origem em vez de `api.*`/`ws.*`**: Caddy roteia `/api/*`, `/broadcasting/auth` e `/app/*` em qualquer host para api/reverb. Sem CORS dinâmico. `REVERB_ALLOWED_ORIGINS=*` é aceitável porque **todo canal é privado** (usuário 2026-12-10: sem mistura e sem entrar em canal sem permissão): painel assina em `/broadcasting/auth` (matriz da sessão), vitrine em `/api/v1/vitrine/broadcasting/auth` (matriz do host).
2. **Painel identifica o tenant pela sessão**: middleware `InitializeTenancyFromSession` lê `session('tenant_id')` (sessão no Redis central) **antes** do `auth:sanctum`.
3. **Vitrine identifica pelo host**: middleware `InitializeTenancyByVitrineHost` usa `X-Tenant-Host` só com o segredo `SSR_TOKEN` no header `X-Ssr-Token` (decisão de 2026-12-10, no lugar da confiança por rede); senão usa `Host`. O Caddy remove os dois de fora, e a API só é alcançável por ele.
4. **Anti-bot do lead**: honeypot + tempo mínimo de 3 s entre render e envio (campo `rendered_at` assinado) + rate limit. Escada de troca: (a) mais de 5% de leads marcados como spam numa semana → ligar Cloudflare Turnstile (invisível; citar a Cloudflare na política de privacidade); (b) bot identificado passando pelo Turnstile → captcha com desafio. Lead precisa de flag `is_spam` marcável no painel para medir o gatilho.
5. **Fotos** só via `Storage::disk('media')` (gravar e gerar URL; proibido caminho de arquivo direto). MVP/dev: driver `local` em `/srv/media/{tenant_id}/vehicles/{vehicle_id}/{uuid}-{400|1200}.webp`, servido pelo Caddy em `/media/*` com cache longo. Produção com mais de um nó: driver `s3` apontando para storage S3-compatível no Brasil (MinIO ou provedor nacional) — troca só de config. Nome UUID v4 (não adivinhável).
6. **Política de privacidade** por tenant em tabela `privacy_policies`; `tenant:create` publica a v1 a partir de `apps/api/resources/legal/privacidade.md`.
7. **Papéis**: `owner | manager | seller`. Filiais/garagem: só `owner|manager`. Estoque e leads: todos.

## Foco de revisão (entradas que a spec implica e que mais mordem)
1. Host de domínio não cadastrado, ou tenant removido → **404 problem+json**, nunca 500 nem fallback para o central. → teste na Tarefa 5.
2. Lead para veículo `vendido`, inexistente ou de outra revenda → 404, e nada gravado em nenhum schema. → teste na Tarefa 12.
3. Preço digitado no formato brasileiro (`R$ 45.900,00`, `45.900`) → o painel converte para `4590000` centavos; a API recusa decimal/string com 422. → testes nas Tarefas 9 e 10.
4. `tenant:create` falhando no meio (migration quebrada) → schema, usuário MySQL e linha central removidos; rodar de novo funciona. → teste na Tarefa 4.
5. Excluir filial que ainda tem veículos → 409 com contagem, sem cascata. → teste na Tarefa 7.

---

## Mapa de arquivos

```
apps/api/
  app/Tenancy/InitializeTenancyFromSession.php      # painel
  app/Tenancy/InitializeTenancyByVitrineHost.php    # vitrine
  app/Actions/<Domínio>/<VerboSubstantivo>.php     # regra de negócio (ADR 0004); 1ª: Tenants/CreateTenant
  app/Console/Commands/TenantCreate.php
  app/Console/Commands/LeadsPurgeExpired.php
  app/Console/Commands/FipeSync.php
  app/Models/{Tenant,UserIndex,Fipe}.php                                    # central
  app/Models/Tenant/{User,Location,Vehicle,VehiclePhoto,VehicleTransfer,Lead,PrivacyPolicy,VehicleLookupLog}.php
  app/Http/Controllers/Api/V1/{Auth,Location,Garage,Vehicle,VehiclePhoto,Lead,Fipe,VehicleLookup}Controller.php
  app/Http/Controllers/Api/V1/Vitrine/{Site,Vehicle,Lead,Privacy}Controller.php
  app/Http/Controllers/Internal/{Health,TlsAsk}Controller.php
  app/Http/Resources/...                                                     # saída sempre via Resource
  app/Events/{VehicleUpdated,LeadCreated}.php
  app/Media/PhotoProcessor.php
  app/Fipe/{FipeSource,FakeFipeSource,<Fornecedor>FipeSource}.php
  app/Jobs/SyncFipeModel.php
  app/Lookup/{VehicleLookup,LookupResult,PlateOrVin,FakeVehicleLookup,FipeMatcher,FipeMatch}.php
  app/Exceptions/ProblemJson.php
  database/migrations/            # central
  database/migrations/tenant/     # por matriz
  routes/{api.php,tenant-api.php,channels.php,console.php}
  tests/Feature/..., tests/Unit/..., tests/Support/TenantTestCase.php
apps/web/
  projects/ui/          # tokens + componentes base
  projects/api-client/  # tipos e serviços HTTP
  projects/vitrine/     # SSR
  projects/painel/      # SPA
  e2e/                  # Playwright
infra/caddy/Caddyfile
scripts/load/smoke.js
docker-compose.yml       # dev: mysql, redis, mailpit
docs/EXAMPLE-TDD.md
```

---

## Parte A — esqueleto (Fase 3 do bootstrap)

### Tarefa 1: Scaffold da API, compose de dev, `/health` e exemplo TDD

**Arquivos:**
- Criar: `apps/api/` (via `composer create-project laravel/laravel:^13 apps/api`), `docker-compose.yml`, `.editorconfig`, `.gitignore` raiz, `docs/EXAMPLE-TDD.md`
- Criar: `apps/api/app/Http/Controllers/Internal/HealthController.php`, `apps/api/app/Exceptions/ProblemJson.php`
- Teste: `apps/api/tests/Feature/HealthTest.php`, `apps/api/tests/Feature/ProblemJsonTest.php`

**Interfaces:**
- Produz: `GET /health` → `200 {"status":"ok","checks":{"db":"ok","redis":"ok"}}` ou `503` com o check que falhou como `"fail"`. Renderização problem+json para qualquer exceção em `api/*`.

- [ ] **Passo 1:** scaffold; instalar Pest, Larastan (nível 6), Pint; `docker-compose.yml` com `mysql:8.4` (root só local), `redis:7`. Conferir na doc: `laravel.com/docs/13.x/installation`, `pestphp.com/docs/installation`. `.env` no `.gitignore`; `.env.example` sem segredo.
- [ ] **Passo 2: teste vermelho**
```php
it('reports ok when db and redis respond', function () {
    $this->getJson('/health')->assertOk()
        ->assertExactJson(['status' => 'ok', 'checks' => ['db' => 'ok', 'redis' => 'ok']]);
});
it('returns 503 naming the failed check', function () {
    config(['database.connections.mysql.port' => 1]); DB::purge('mysql');
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.db', 'fail');
});
it('renders api errors as problem+json', function () {
    $this->getJson('/api/v1/nao-existe')->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status']);
});
```
- [ ] **Passo 3:** rodar `cd apps/api && ./vendor/bin/pest` → FAIL (rota inexistente).
- [ ] **Passo 4:** `HealthController::__invoke(): JsonResponse` (`DB::select('select 1')`, `Redis::ping()`, cada um em try/catch); `ProblemJson::render(Throwable, Request): ?Response` registrado em `bootstrap/app.php` → `withExceptions` para `api/*`. 422 inclui `errors`.
- [ ] **Passo 5:** `./vendor/bin/pest` → PASS. `./vendor/bin/pint --test` e `./vendor/bin/phpstan` limpos.
- [ ] **Passo 6:** escrever `docs/EXAMPLE-TDD.md` com o ciclo real do `/health` (teste, falha vista, código, verde). Máx. 40 linhas.
- [ ] **Passo 7:** entregar bloco de commit `chore(api): scaffold Laravel 13, /health e problem+json`.

### Tarefa 2: Workspace Angular (vitrine SSR + painel + libs) e Playwright

**Arquivos:**
- Criar: `apps/web/` via `ng new web --create-application=false --directory apps/web`; `ng g application vitrine --ssr`; `ng g application painel`; `ng g library ui`; `ng g library api-client`; `apps/web/playwright.config.ts`; `apps/web/e2e/smoke.spec.ts`; `apps/web/eslint.config.js` com regra de fronteira.
- Teste: `apps/web/projects/*/src/**/*.spec.ts` (Vitest), `apps/web/e2e/smoke.spec.ts`

**Interfaces:**
- Produz: scripts npm `test`, `lint`, `typecheck` (`tsc -p` de cada projeto), `e2e`, `build`. Projetos Playwright `mobile` (375×812) e `desktop` (1280×800).

- [ ] **Passo 1:** scaffold; conferir em `angular.dev` (Angular 22: runner padrão, `@angular/ssr`) e `playwright.dev/docs/test-configuration`. Node conforme `engines` do Angular 22.
- [ ] **Passo 2: teste vermelho de arquitetura** — `eslint` com `no-restricted-imports`: `projects/vitrine/**` não importa `projects/painel/**` e vice-versa. Teste: arquivo-isca `projects/vitrine/src/isca.ts` importando do painel → `npm run lint` FALHA; remover a isca.
- [ ] **Passo 3: E2E vermelho** `smoke.spec.ts`: `GET /` da vitrine com `javaScriptEnabled: false` contém `<h1>` com o texto `Estoque`; painel `/login` mostra campo `E-mail`.
- [ ] **Passo 4:** páginas mínimas para passar; `npm test && npm run e2e` → PASS nos dois viewports.
- [ ] **Passo 5:** commit `chore(web): workspace Angular com vitrine SSR, painel e libs`.

### Tarefa 3: Tokens e componentes base (skill `frontend-ux`) + k6 smoke

**Arquivos:**
- Criar: `apps/web/projects/ui/src/tokens.css` (cores OKLCH semânticas light/dark, espaço 8pt, raios, tipografia), componentes `ui-button`, `ui-input`, `ui-select`, `ui-card`, `ui-skeleton`, `ui-empty`, `ui-error`; `scripts/load/smoke.js`
- Teste: specs Vitest de cada componente; `apps/web/e2e/tokens.spec.ts`

**Interfaces:**
- Produz: seletores `ui-*` com inputs `variant`, `size`, `loading`, `disabled`; tema por `[data-theme=dark]` + `prefers-color-scheme`.

- [ ] **Passo 1:** carregar `frontend-ux` e seguir o procedimento dela para os tokens (breakpoints 375/768/1024/1280).
- [ ] **Passo 2: testes vermelhos:** `ui-button` com `loading` fica `aria-busy="true"` e `disabled`; `ui-input` com erro liga `aria-describedby` à mensagem; E2E `tokens.spec.ts` página `/_ui` (só em dev) sem erro axe em light e dark nos dois viewports.
- [ ] **Passo 3:** implementar; `npm test && npm run e2e` → PASS.
- [ ] **Passo 4:** `scripts/load/smoke.js` (k6, conferir `grafana.com/docs/k6` thresholds): 10 VUs, 30 s, `GET /health` e `GET /` da vitrine; thresholds `http_req_duration: ['p(95)<500']`, `http_req_failed: ['rate<0.01']`. Rodar contra o dev local e anotar o número em `docs/SCALE.md` (degrau 2, local).
- [ ] **Passo 5:** commit `feat(ui): tokens, componentes base e smoke k6`.

---

## Parte B — features da fatia (depois do bootstrap)

### Tarefa 4: Tenancy + `tenant:create` com usuário MySQL por schema (critério 1)

**Arquivos:**
- Criar: `apps/api/app/Models/Tenant.php`, `app/Models/UserIndex.php`, `app/Actions/Tenants/CreateTenant.php` (**exemplo de referência do ADR 0004**), `app/Console/Commands/TenantCreate.php`, migrations centrais `tenants`, `domains`, `user_index`; `tests/Support/TenantTestCase.php`
- Modificar: `config/tenancy.php` (instalado por `php artisan tenancy:install`)
- Teste: `tests/Feature/Tenancy/CreateTenantTest.php` (Action), `tests/Feature/Tenancy/TenantCreateCommandTest.php` (comando), `tests/Feature/Tenancy/IsolationTest.php`

**Interfaces:**
- Produz: `final class App\Actions\Tenants\CreateTenant { public function handle(string $slug, string $name, string $adminEmail, string $adminName, string $adminPassword): Tenant }` — valida slug/senha/duplicidade (lança `InvalidArgumentException` com mensagem), faz todo o trabalho e o rollback. O painel de admin futuro chama a mesma Action.
- Produz: `php artisan tenant:create {slug} {name} {admin_email} {--admin-name=}` (senha lida por `secret()`, mín. 12) — só lê a entrada, chama `CreateTenant::handle()` e imprime o resultado/erro. `Tenant` com `id` = slug, `tenancy_db_name` = `tenant_<slug>`, `tenancy_db_username`/`tenancy_db_password` (senha cifrada pelo cast `encrypted` do Laravel). `UserIndex(email PK, tenant_id)`. `TenantTestCase` com `$this->tenantA`/`$this->tenantB` criados **uma vez por execução** e `actingInTenant(Tenant, ?User): User`.
- Slug: `^[a-z0-9]{3,30}$`.

- [ ] **Passo 1:** `composer require stancl/tenancy:3.10.1`; conferir `tenancyforlaravel.com/docs/v3` (multi-database, `PermissionControlledMySQLDatabaseManager`, `TenantCreated` pipeline). Configurar o manager para MySQL.
- [ ] **Passo 2: testes vermelhos**
```php
it('creates schema, mysql user, migrations, garage and policy v1', function () {
    $this->artisan('tenant:create', ['slug' => 'lojaz', 'name' => 'Loja Z', 'admin_email' => 'z@x.com'])
        ->expectsQuestion('Senha do admin', 'senha-forte-123')->assertSuccessful();
    expect(DB::select("SHOW DATABASES LIKE 'tenant_lojaz'"))->toHaveCount(1);
    expect(UserIndex::find('z@x.com')->tenant_id)->toBe('lojaz');
    tenancy()->initialize(Tenant::find('lojaz'));
    expect(Location::where('type', 'garage')->where('active', false)->count())->toBe(1);
    expect(PrivacyPolicy::current()->version)->toBe(1);
});
it('denies tenant A mysql user on tenant B schema', function () {
    $pdo = pdoAs($this->tenantA->tenancy_db_username, $this->tenantA->tenancy_db_password);
    expect(fn () => $pdo->query('SELECT * FROM tenant_b.users'))->toThrow(PDOException::class, '1142');
});
it('rolls back everything when a migration fails', function () {
    // migration-isca em tests/fixtures/broken-migration registrada só neste teste
    $this->artisan('tenant:create', [...])->expectsQuestion(...)->assertFailed();
    expect(DB::select("SHOW DATABASES LIKE 'tenant_lojay'"))->toBeEmpty();
    expect(DB::select("SELECT user FROM mysql.user WHERE user LIKE '%lojay%'"))->toBeEmpty();
    expect(Tenant::find('lojay'))->toBeNull();
    // e rodar de novo sem a isca funciona
});
it('rejects duplicate slug and admin email already indexed', ...); // 2 casos, assertFailed + mensagem
```
(`pdoAs()` é helper em `tests/Pest.php`; `1142` = SELECT command denied.)
Os casos de schema, rollback e duplicidade exercitam a Action direto (`app(CreateTenant::class)->handle(...)`, `toThrow(InvalidArgumentException::class)` nos inválidos). O teste do comando cobre só o caminho feliz e a mensagem de erro repassada (`assertFailed` + `expectsOutputToContain`).
- [ ] **Passo 3:** `pest tests/Feature/Tenancy` → FAIL.
- [ ] **Passo 4:** implementar `CreateTenant::handle()` — valida, cria `Tenant` + `Domain` `<slug>.<APP_BASE_DOMAIN>`, deixa o pipeline criar schema/usuário/migrations, cria admin `owner` no tenant, `UserIndex`, garagem inativa e policy v1; em qualquer exceção: `$tenant->delete()` (dispara `DeleteDatabase`, que remove schema e usuário) + apaga `UserIndex` e relança. Depois, `TenantCreate::handle(): int` fino: lê argumentos e `secret()`, chama a Action, `InvalidArgumentException` → `error()` + `FAILURE`. Atualizar o ADR 0004 com o caminho real do exemplo, se mudar.
- [ ] **Passo 5:** PASS. **Passo 6:** commit `feat(api): tenant:create com schema e usuário MySQL por matriz`.

> **Mudança 2026-12-09 (vale para as Tarefas 5–16):** o usuário MySQL da matriz não tem DELETE. Todo "excluir" (filial, foto, veículo) é soft delete; apagar de verdade só pelo usuário `expurgo` (Tarefa 12, GRANT por tabela e por schema). Migrations: `tenants:migrar`.

### Tarefa 5: Identificação do tenant (painel por sessão, vitrine por host) e `tls-ask` (critérios 2, 8)

**Arquivos:**
- Criar: `app/Tenancy/InitializeTenancyFromSession.php`, `app/Tenancy/InitializeTenancyByVitrineHost.php`, `app/Http/Controllers/Internal/TlsAskController.php`, `app/Console/Commands/TenantDomainAdd.php`, `routes/tenant-api.php`
- Teste: `tests/Feature/Tenancy/IdentificationTest.php`, `tests/Feature/TlsAskTest.php`

**Interfaces:**
- Produz: grupos de rota `painel` (`web` + `InitializeTenancyFromSession` + `auth:sanctum`) em `/api/v1/*` e `vitrine` (`InitializeTenancyByVitrineHost`) em `/api/v1/vitrine/*`. (borda já pronta: SSR e Caddy chegam pela porta interna `:8081`, único caminho que mantém `X-Tenant-Host`) `GET /internal/tls-ask?domain=` → 200 se o domínio está em `domains`, senão 404 (só da rede interna). `php artisan tenant:domain-add {tenant} {domain} {--primary}` (marca `tenants.primary_domain`).

- [x] **Passo 1: testes vermelhos:** host `naoexiste.com` em `/api/v1/vitrine/site` → 404 problem+json; host `a.<base>` → 200 com `tenant` = `a`; `X-Tenant-Host: b.<base>` vindo de IP externo é ignorado (responde pelo `Host`); vindo de `INTERNAL_CIDRS` é usado; `/api/v1/vehicles` sem sessão → 401; sessão com `tenant_id` de tenant apagado → 401 e sessão invalidada; `tls-ask` com domínio cadastrado → 200, não cadastrado → 404, de IP externo → 403; `tenant:domain-add` recusa domínio já usado por outra revenda.
- [x] **Passo 2:** FAIL → implementar (middlewares com `tenancy()->initialize()`; `IpUtils::checkIp` para o CIDR) → PASS.
- [ ] **Passo 3:** commit `feat(api): identificação do tenant por sessão e por host, tls-ask`.

### Tarefa 6: Login da equipe (critério 2)

**Arquivos:**
- Criar: `app/Http/Controllers/Api/V1/AuthController.php`, `app/Models/Tenant/User.php`, migration tenant `users`
- Modificar: `config/sanctum.php` (`stateful` = `painel.<base>`), `config/session.php` (driver redis, `secure`, `same_site=lax`, `http_only`)
- Teste: `tests/Feature/Auth/LoginTest.php`
- Front: `projects/painel/src/app/auth/{login.page.ts,auth.service.ts,auth.guard.ts}` + specs

**Interfaces:**
- Produz: `GET /sanctum/csrf-cookie`; `POST /api/v1/auth/login {email,password}` → 204; `POST /api/v1/auth/logout` → 204; `GET /api/v1/me` → `{id,name,email,role,tenant:{id,name}}`. `User.role ∈ owner|manager|seller`. Front: `AuthService.login(email, password): Promise<void>`, `AuthService.me: Signal<Me|null>`, `authGuard`.

- [ ] **Passo 1:** conferir `laravel.com/docs/13.x/sanctum#spa-authentication`.
- [ ] **Passo 2: testes vermelhos:** login certo → 204 e cookie de sessão com `HttpOnly`, `Secure`, `SameSite=lax`; `session('tenant_id')` = tenant do índice; senha errada → 422 com a **mesma** mensagem de e-mail inexistente; 6ª tentativa no mesmo minuto (IP+e-mail) → 429; sessão regenerada no login (id muda); `/me` após logout → 401.
- [ ] **Passo 3:** FAIL → implementar `AuthController::login(LoginRequest): Response` (busca `UserIndex`, inicializa tenancy, `Auth::attempt`, grava `tenant_id`, `session()->regenerate()`; `RateLimiter` 5/min por `ip|email`) → PASS.
- [ ] **Passo 4: front** — specs: login com 422 mostra erro no campo e não navega; sucesso navega para `/estoque`; guard redireciona para `/login` sem `me`. E2E 375/1280 no fluxo real contra a API de dev. Implementar → PASS.
- [ ] **Passo 5:** commit `feat: login da equipe com Sanctum por cookie e rate limit`.

### Tarefa 7: Filiais e garagem (critério 3)

**Arquivos:**
- Criar: `app/Models/Tenant/Location.php`, migration tenant `locations` (`id, type enum(branch,garage), name, street, number, district, city, state char(2), zip, phone, active`), `LocationController`, `GarageController`, `LocationPolicy`, `LocationResource`
- Teste: `tests/Feature/LocationTest.php`
- Front: `projects/painel/src/app/locais/{locais.page.ts,local-form.component.ts}` + specs

**Interfaces:**
- Produz: `GET|POST /api/v1/locations`, `GET|PUT|DELETE /api/v1/locations/{id}` (só `branch`); `PUT /api/v1/garage {active: bool}`. `LocationResource {id,type,name,city,state,active,vehicles_count}`.

- [ ] **Passo 1: testes vermelhos:** `owner` cria filial → 201; `seller` → 403; ID de filial do tenant B pela sessão do A → 404; `DELETE` de filial com 2 veículos → 409 `detail` contendo `2 veículos`; `DELETE`/`PUT` na garagem via `/locations/{id}` → 404; `PUT /garage {active:true}` liga; `state` fora das UFs → 422.
- [ ] **Passo 2:** FAIL → implementar → PASS.
- [ ] **Passo 3: front:** lista com estados loading/vazio/erro, form com validação; spec do 409 mostrando a mensagem. PASS.
- [ ] **Passo 4:** commit `feat: filiais e garagem da matriz`.

### Tarefa 8: Tabela FIPE no banco central, atualizada todo mês

A FIPE fica numa **única tabela** do banco central, com o preço da tabela de referência mais recente. Uma vez por mês, um job varre a FIPE inteira (carros, motos e caminhões) e atualiza a tabela.

**Arquivos:**
- Criar: migration central `fipe` — `id, type enum(carros,motos,caminhoes), brand_fipe_id, brand, model_fipe_id, model, fipe_code, year_model, fuel, label, price_cents, reference_month date, updated_at`; `unique(fipe_code, year_model, fuel)`; índices `(type, brand)` e `(type, brand_fipe_id, model)` para os selects do painel. `year_model = 32000` é o "zero km" da FIPE.
- Criar: `app/Models/Fipe.php` (`protected $connection = 'central'`), `app/Fipe/{FipeSource,FakeFipeSource,<Fornecedor>FipeSource}.php`, `app/Console/Commands/FipeSync.php`, `app/Jobs/SyncFipeModel.php`, `FipeController`
- Teste: `tests/Feature/Fipe/FipeSyncTest.php`, `tests/Feature/Fipe/FipeApiTest.php`

**Interfaces:**
- Produz: `interface FipeSource { latestReference(): array{code:string, month:string}; brands(string $type, string $ref): iterable; models(string $type, string $brandId, string $ref): iterable; years(string $type, string $brandId, string $modelId, string $ref): iterable; price(string $type, string $brandId, string $modelId, string $yearId, string $ref): array{fipe_code, year_model, fuel, label, price_cents}; }`. O adaptador converte `R$ 45.900,00` para centavos.
- `php artisan fipe:sync {--type=*}` agendado **mensalmente** (`monthlyOn(5)`, depois que a FIPE publica a tabela do mês). Lê a referência mais recente e enfileira um `SyncFipeModel` por modelo na fila `fipe`.
- `SyncFipeModel` faz upsert por `(fipe_code, year_model, fuel)` e grava `reference_month`. É idempotente: a linha com `reference_month` igual ao mês atual é pulada, o que torna a varredura retomável sem tabela de controle.
- Throttle `FIPE_RATE_PER_MINUTE` (`RateLimiter`; estourou → `release()` com atraso, inclusive para o dia seguinte se a cota diária acabar); retry `[60, 300, 900]`; erro num modelo não derruba os outros.
- Linha que sumiu da FIPE não é apagada (veículos antigos apontam para ela); fica com o `reference_month` antigo.
- API (painel): `GET /api/v1/fipe/{type}/brands`, `/fipe/{type}/brands/{brandFipeId}/models`, `/fipe/{type}/models/{modelFipeId}/years` (cada ano com `fipe_code`, `year_model`, `fuel`, `label`, `price_cents`).

- [ ] **Passo 1: escolher e conferir a fonte.** API da FIPE (`veiculos.fipe.org.br`, sem doc oficial) ou o espelho Parallelum (`fipe.parallelum.com.br/api/v2`, com token e cota diária). Conferir: endpoints, parâmetro de referência, **cota** e termos de uso. Volume: um preço por ano-modelo, dezenas de milhares por mês. Se a cota não fechar a varredura em ~5 dias, avisar o usuário.
- [ ] **Passo 2: testes vermelhos** (`FakeFipeSource`: 2 tipos, 2 marcas, 3 modelos, 5 anos):
  - primeira execução → 5 linhas em `fipe`, todas com `reference_month` do mês da fonte.
  - mês seguinte com preço diferente → as mesmas 5 linhas, preço e `reference_month` atualizados, sem duplicar.
  - rodar de novo no mesmo mês → `price()` não é chamado (spy no fake).
  - fake lança exceção em 1 modelo → os outros atualizam; rodar de novo busca só esse modelo.
  - ano que some no mês novo → a linha continua, com o `reference_month` anterior.
  - adaptador: `'R$ 45.900,00'` → `4590000`; `'R$ 1.234.567,89'` → `123456789`.
  - `FIPE_RATE_PER_MINUTE=2` → o 3º job no mesmo minuto volta para a fila (`assertReleased`).
  - com tenancy inicializada, `GET /api/v1/fipe/carros/brands` ainda lê o central.
- [ ] **Passo 3:** FAIL → implementar → PASS.
- [ ] **Passo 4:** rodar contra a fonte real só com `--type=motos` em dev e anotar o tempo e as requisições gastas em `docs/SCALE.md`.
- [ ] **Passo 5:** commit `feat(api): tabela FIPE central com atualização mensal`.

### Tarefa 9: Estoque — CRUD de veículo e transferência (critério 4)

**Arquivos:**
- Criar: migrations tenant `vehicles(id, slug unique, fipe_code, year_model, year_manufacture, brand_name, model_name, version_name, km, price_cents, color, transmission enum(manual,automatico,cvt), fuel enum(flex,gasolina,etanol,diesel,eletrico,hibrido), plate null, vin null, description text, location_id FK restrict, status enum(disponivel,reservado,vendido), data_source, timestamps)`, `vehicle_transfers(vehicle_id, from_location_id, to_location_id, user_id, created_at)`; `Vehicle`, `VehicleTransfer`, `VehicleController`, `StoreVehicleRequest`, `VehicleResource`
- Teste: `tests/Feature/VehicleTest.php`

**Interfaces:**
- Consome: `Fipe` (Tarefa 8) para preencher `brand_name/model_name/version_name` a partir de `fipe_code + year_model`.
- Produz: `GET /api/v1/vehicles?location_id=&status=&q=&page=` (paginado 20), `POST`, `GET|PUT|DELETE /api/v1/vehicles/{id}`, `POST /api/v1/vehicles/{id}/transfer {location_id}`. `VehicleResource {id, slug, title, brand_name, model_name, version_name, year_model, km, price_cents, status, location:{id,name,type}, photos:[{url_400,url_1200}]}`. Evento `VehicleSaved` (interno, para cache).

- [ ] **Passo 1: testes vermelhos:** criar sem `location_id` → 422; com `fipe_code` inexistente → 422; com `price_cents: "45.900,00"` ou `45900.5` → 422; criação preenche nomes FIPE; `slug` = `marca-modelo-ano-<id>`; ID do tenant B → 404; filtro `location_id` devolve só os daquele local; local garagem inativa → 422; `transfer` troca o local e grava `vehicle_transfers` com `user_id` e `from/to`; `transfer` para o mesmo local → 422; placa (`ABC1234`/`ABC1D23`) e chassi (17, sem I/O/Q) validados quando enviados.
- [ ] **Passo 2:** FAIL → implementar → PASS. **Passo 3:** commit `feat(api): estoque com FIPE, filtro por local e transferência`.

### Tarefa 10: Painel do estoque (lista, form com FIPE em cascata, preço BR)

**Arquivos:**
- Criar: `projects/api-client/src/vehicles.ts`, `projects/painel/src/app/estoque/{estoque.page.ts,veiculo-form.page.ts}`, `projects/ui/src/money.ts`
- Teste: specs Vitest + `e2e/estoque.spec.ts`

**Interfaces:**
- Produz: `parseBrlToCents(input: string): number | null`, `formatCents(cents: number): string` (`R$ 45.900,00`, `Intl.NumberFormat('pt-BR')`).

- [ ] **Passo 1: testes vermelhos:** `parseBrlToCents('R$ 45.900,00') === 4590000`, `('45.900') === 4590000`, `('45900,5') === 4590050`, `('abc') === null`, `('-1') === null`; form: escolher marca carrega modelos, escolher modelo carrega anos; submit sem local mostra erro; 422 da API pinta os campos; lista filtra por local pela query string; estados loading/vazio/erro.
- [ ] **Passo 2:** FAIL → implementar → PASS. E2E em 375 e 1280. **Passo 3:** commit `feat(painel): estoque com FIPE em cascata`.

### Tarefa 11: Fotos (upload validado e reprocessado)

**Arquivos:**
- Criar: migration tenant `vehicle_photos(id, vehicle_id, uuid, position)`, `app/Media/PhotoProcessor.php`, `VehiclePhotoController`; config de disco `media` (root `MEDIA_ROOT`, padrão `/srv/media`)
- Teste: `tests/Feature/VehiclePhotoTest.php`
- Front: componente de upload no form do veículo

**Interfaces:**
- Produz: `POST /api/v1/vehicles/{id}/photos` (multipart `photo`), `DELETE /api/v1/vehicles/{id}/photos/{photoId}`, `PUT /api/v1/vehicles/{id}/photos/order {ids:[]}`. `PhotoProcessor::store(UploadedFile, string $tenantId, int $vehicleId): string $uuid` grava `{tenant}/vehicles/{id}/{uuid}-400.webp` e `-1200.webp` (sem EXIF). URL pública sempre por `Storage::disk('media')->url(...)` (no driver local resolve para `/media/{tenant}/vehicles/{id}/{uuid}-{w}.webp`). Teste com `Storage::fake('media')`.

- [ ] **Passo 1: testes vermelhos:** JPEG válido → 201 e os dois WebP existem no disco fake; PHP renomeado para `.jpg` → 422; > 10 MB → 422; > 20 fotos no veículo → 422; o arquivo final não contém o EXIF de GPS do original; foto de veículo de outro tenant → 404; apagar veículo apaga as fotos do disco.
- [ ] **Passo 2:** `composer require intervention/image:^3` (conferir doc v3). FAIL → implementar → PASS. **Passo 3:** commit `feat: fotos de veículo reprocessadas em WebP`.

### Tarefa 12: API pública da vitrine + lead (critérios 5, 7)

**Arquivos:**
- Criar: `Vitrine/{SiteController,VehicleController,LeadController,PrivacyController}`, migrations tenant `leads(id, vehicle_id, location_id, name, phone, email null, message, privacy_policy_version, privacy_accepted_at, last_interaction_at, timestamps)`, `privacy_policies(version, body, published_at)`; `apps/api/resources/legal/privacidade.md`; `app/Console/Commands/LeadsPurgeExpired.php`
- Teste: `tests/Feature/Vitrine/VitrineApiTest.php`, `tests/Feature/Vitrine/LeadTest.php`, `tests/Feature/LeadsPurgeTest.php`

**Interfaces:**
- Produz: `GET /api/v1/vitrine/site` → `{tenant, name, canonical_host, locations:[...]}`; `GET /api/v1/vitrine/vehicles?brand=&model=&price_min=&price_max=&year_min=&year_max=&location_id=&page=` (só `disponivel|reservado`, cache `t:{id}:vitrine:lista:{hash}` 60 s, limpo em `VehicleSaved`); `GET /api/v1/vitrine/vehicles/{slug}`; `GET /api/v1/vitrine/privacy` → `{version, body}`; `POST /api/v1/vitrine/leads {vehicle_slug, name, phone, email?, message, privacy_version, website (honeypot), rendered_at (assinado)}` → 201 `{}`. `leads:purge-expired` agendado diário. Evento `LeadCreated`.

- [ ] **Passo 1: testes vermelhos:**
  - lista não traz `vendido`, nem `plate`/`vin` na saída; filtro de preço/ano funciona; cache invalidado após `PUT` do veículo.
  - lead: grava `privacy_policy_version` = versão atual e `privacy_accepted_at`; `privacy_version` diferente da atual → 422; veículo `vendido` ou slug de outra revenda → 404 e `Lead::count()` = 0 nos dois schemas; honeypot preenchido → 201 sem gravar; `rendered_at` < 3 s → 422; 6º lead/min do mesmo IP → 429; `location_id` do lead = local do veículo; `Log::spy()` — nenhum log contém o telefone.
  - purge: lead com `last_interaction_at` = hoje −12 meses −1 dia apagado; −11 meses mantido; roda em todos os tenants.
- [ ] **Passo 2:** FAIL → implementar → PASS. **Passo 3:** commit `feat(api): API da vitrine, lead com aceite LGPD e expurgo de 12 meses`.

### Tarefa 13: Tempo real (critérios 6, 7)

**Arquivos:**
- Criar: `app/Events/VehicleUpdated.php` (privado `tenant.{id}.estoque`, payload `{id, slug, status, price_cents}`), `app/Events/LeadCreated.php` (privado `tenant.{id}.crm`, payload `{id, vehicle_id, name, created_at}`); `routes/channels.php`; `projects/api-client/src/realtime.ts`
- Criar também: `LeadController` (painel) e `projects/painel/src/app/leads/leads.page.ts`
- Teste: `tests/Feature/Realtime/BroadcastTest.php`, `tests/Feature/LeadPanelTest.php`, `e2e/realtime.spec.ts`

**Interfaces:**
- Consome: `Vehicle` (Tarefa 9), `Lead` (Tarefa 12).
- Produz: `GET /api/v1/leads?location_id=&page=` (painel, mais recentes primeiro; ID de outro tenant → 404). `Realtime.vehicleUpdates(tenantId): Observable<VehicleUpdate>` e `Realtime.leads(tenantId): Observable<LeadCreatedMsg>` — só instanciam Echo quando `isPlatformBrowser`. Eventos `ShouldBroadcast` + `ShouldDispatchAfterCommit`, fila com `QueueTenancyBootstrapper`.

- [ ] **Passo 1:** `php artisan install:broadcasting --reverb`; conferir `laravel.com/docs/13.x/reverb` e `/broadcasting`.
- [ ] **Passo 2: testes vermelhos:** mudar status/preço dispara `VehicleUpdated` no canal do tenant certo (`Event::fake`); mudar só a descrição não dispara; usuário do A em `POST /broadcasting/auth` para `private-tenant.b.crm` → 403, para `tenant.a.crm` → 200 (comparar a matriz, nunca o id do usuário: repete entre schemas); no host do A, `POST /api/v1/vitrine/broadcasting/auth` para `private-tenant.a.estoque` → 200, para `tenant.b.estoque` ou qualquer `crm` → 403; lead do A dispara `LeadCreated` só em `tenant.a.crm`.
- [ ] **Passo 3:** FAIL → implementar → PASS.
- [ ] **Passo 4: E2E** `realtime.spec.ts` (com Reverb + worker do compose): abre a vitrine do veículo, muda o preço no painel em outra aba, novo preço visível em ≤ 2000 ms; lead enviado aparece na lista do painel em ≤ 2000 ms. **Passo 5:** commit `feat: tempo real de estoque e leads via Reverb`.

### Tarefa 14: Vitrine SSR (critério 5) e redirecionamento para domínio próprio (critério 8)

**Arquivos:**
- Criar: `projects/vitrine/src/app/{lista.page.ts,veiculo.page.ts,privacidade.page.ts,lead-form.component.ts,seo.ts}`, `projects/vitrine/src/server.ts` (modificar o gerado)
- Teste: specs Vitest + `e2e/vitrine.spec.ts`

**Interfaces:**
- Consome: API da vitrine (Tarefa 12) via `api-client`; no servidor chama `API_INTERNAL_URL` (= `http://caddy:8081`) com `X-Tenant-Host` = host original e `X-Ssr-Token` (lido de secret só no servidor, nunca no bundle do navegador); no navegador chama `/api/v1/vitrine/*` na mesma origem.
- Produz: rotas `/`, `/carros/:slug`, `/privacidade`. `buildVehicleJsonLd(v: VehicleDto, canonical: string): object` (`@type: Vehicle`, `name`, `brand`, `model`, `vehicleModelDate`, `mileageFromOdometer`, `offers.price` em reais, `priceCurrency: BRL`).

- [ ] **Passo 1: testes vermelhos:**
  - `buildVehicleJsonLd` com `price_cents: 4590000` → `offers.price` = `45900.00`.
  - E2E com JS desligado: `/carros/<slug>` tem `<title>` com marca+modelo, `<meta name=description>`, `<link rel=canonical href="https://<canonical_host>/carros/<slug>">`, `<script type="application/ld+json">` e o texto `R$ 45.900,00` no HTML.
  - `server.ts`: host ≠ `canonical_host` → 301 para `https://<canonical_host><path>`; host desconhecido → 404 (página de erro, não 500).
  - lead-form: checkbox de aceite obrigatório com link `/privacidade`; sucesso mostra confirmação; erro 429 mostra "muitas tentativas".
  - filtros refletem na URL (`?marca=&preco_max=`) e sobrevivem a reload; 375 px sem rolagem horizontal.
- [ ] **Passo 2:** FAIL → implementar → PASS. **Passo 3:** commit `feat(vitrine): SSR com SEO, filtros, lead e 301 para domínio próprio`.

### Tarefa 15: Borda Caddy (TLS sob demanda, roteamento, cabeçalhos) (critério 8)

**Arquivos:**
- Modificar: `infra/caddy/Caddyfile`, `infra/caddy/test/test.sh` (a borda base já existe: Fase 5, entrega 2)
- Teste: `make test-caddy` (acrescentar TLS com `local_certs`)

**Interfaces:**
- Consome: `GET /internal/tls-ask` (Tarefa 5).
- Já feito (não refazer): painel × matriz, bloqueios, remoção de `X-Tenant-Host`, `/app/*`, cabeçalhos genéricos. Falta: `on_demand_tls { ask http://localhost:8081/internal/tls-ask }`, porta 443 no `stack.yml` (`mode: host`) com volume em `/data`, `/media/*` → `file_server` em `/srv/media` com `Cache-Control: public, max-age=31536000, immutable`, CSP por app. Em matriz, `/api/*` só `/api/v1/vitrine/*` (rota pública nova da vitrine, inclusive lead, nasce sob esse prefixo).

- [ ] **Passo 1:** conferir `caddyserver.com/docs/automatic-https#on-demand-tls` e `/docs/caddyfile/directives/request_header`; `caddy validate` passa.
- [ ] **Passo 2: testes (script, vermelho antes do Caddyfile):** domínio não cadastrado → handshake TLS falha (`curl` sai ≠ 0); cadastrado → 200; `X-Tenant-Host` enviado de fora não chega ao upstream (mock ecoa cabeçalhos); `/media/../.env` → 404; `painel.<base>/estoque` → `index.html`; cabeçalhos de segurança presentes.
- [ ] **Passo 3:** PASS. **Passo 4:** commit `feat(infra): Caddy com TLS sob demanda e roteamento por host`.

### Tarefa 16: Consulta por placa/chassi — contrato, matcher, registro, fake (flag desligada)

**Arquivos:**
- Criar: `app/Lookup/{VehicleLookup.php, LookupResult.php, PlateOrVin.php, FakeVehicleLookup.php, FipeMatcher.php, FipeMatch.php}`, migration tenant `vehicle_lookup_logs(id, user_id, provider, query_type enum(plate,vin), query_value, cost_cents, cached bool, created_at)`, `VehicleLookupController`; `config/features.php` (`vehicle_lookup` = `env('FEATURE_VEHICLE_LOOKUP', false)`)
- Teste: `tests/Unit/Lookup/{PlateOrVinTest,LookupResultTest,FipeMatcherTest}.php`, `tests/Feature/VehicleLookupTest.php`
- Front: campo "placa ou chassi" no form, escondido pela flag em `GET /api/v1/me` (`features.vehicle_lookup`)

**Interfaces:**
- Produz: `PlateOrVin::parse(string): PlateOrVin` (lança `InvalidArgumentException`); `interface VehicleLookup { lookup(PlateOrVin $q): LookupResult; provider(): string; }`; `LookupResult::fromArray(array): self` com whitelist `plate, vin, brand, model, year_manufacture, year_model, color, fuel, fipe_codes[]`; `FipeMatcher::match(LookupResult): FipeMatch` com `FipeMatch {kind: 'direct'|'candidates'|'none', candidates: Fipe[] (máx. 10, ordenados)}`. `POST /api/v1/vehicle-lookups {query}` → `{result, match}`; flag desligada → 404.

- [ ] **Passo 1: testes vermelhos:**
  - `PlateOrVin`: `ABC1234` e `abc-1d23` válidos (normaliza para maiúsculas, sem hífen); `9BWZZZ377VT004251` válido; chassi com `I`, `O` ou `Q`, ou com 16 caracteres → exceção.
  - `LookupResult::fromArray` com `proprietario`, `cpf`, `nome` → esses campos não existem no objeto nem em `toArray()`.
  - `FipeMatcher`: código FIPE presente no catálogo → `direct`; sem código e 3 versões para marca+modelo+ano → `candidates` com 3, **nunca** `direct`; nada → `none`.
  - endpoint: flag off → 404; flag on com fake → grava `vehicle_lookup_logs`; mesma chassi 2ª vez → `cached = true` sem chamar o fake (spy); limite mensal do tenant (`tenants.data.lookup_monthly_limit`, padrão 100) estourado → 429; placa inválida → 422 sem log.
- [ ] **Passo 2:** FAIL → implementar → PASS. **Passo 3:** commit `feat(api): contrato de consulta por placa/chassi com FipeMatcher e fake`.

---

## Fora deste plano
Adaptador real de placa/chassi, CRM/conversas, pagamento, NF-e, Ionic, painel admin web, cobrança das revendas, exclusão de dados do titular (fatia CRM). CI/CD, staging e observabilidade vêm da Fase 5 do bootstrap (skill `devops`), não deste plano.
