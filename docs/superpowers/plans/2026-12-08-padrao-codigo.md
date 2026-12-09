# Padrão de código (Actions + desempenho verificado) — plano de implementação

> **Para agentes:** executar com superpowers:executing-plans (inline, decisão do usuário). Passos com checkbox (`- [ ]`). O agente não commita: entrega os blocos de commit ao usuário.

**Objetivo:** tornar o padrão do ADR 0004 verificável por máquina antes da primeira feature (Tarefa 4 do plano principal).

**Arquitetura:** desempenho via `Model` estrito no `AppServiceProvider`; camadas via testes `arch()` do Pest numa suíte `Arch`; padrão escrito numa rule e no checklist de revisão; o exemplo de referência nasce na Tarefa 4 do plano principal.

**Stack:** Laravel 13, Pest 5 (arch embutido), Larastan 3.

**Spec:** `docs/superpowers/specs/2026-12-08-padrao-codigo-design.md` · ADR `docs/adr/0004-padrao-codigo-actions.md`

## Restrições globais
- Tudo via container: `docker compose run --rm api ...` (rodar de `/home/lucas/revenda-carros`). Nada no host.
- Sem dependência nova.
- O agente não roda git que altera estado; cada tarefa termina com o bloco de commit para o usuário (um `git add` por linha).
- Antes de escrever expectativas `arch()`, conferir a API atual em `pestphp.com/docs/arch-testing` e dizer em uma linha o que foi conferido.

## Foco de revisão
1. Lazy loading em **produção** não pode virar erro 500 para o comprador: deve logar aviso e seguir. → teste na Tarefa 1.
2. Fora de produção, N+1 tem que quebrar o teste (senão a regra é decoração). → teste na Tarefa 1.
3. Teste de arquitetura vazio passa sem provar nada (`App\Actions` ainda não existe). → Tarefa 2 prova que ele morde com uma violação real (`HealthController` usa `DB`).
4. Larastan 8 pode tentar "consertar" com mudança de comportamento. → só ajuste de tipo; suíte inteira verde depois.
5. A suíte `Arch` precisa rodar no `composer test` e no CI, não só manualmente. → Tarefa 2 registra em `phpunit.xml`.

---

### Tarefa 1: Models estritos + Larastan 8

**Arquivos:**
- Modificar: `apps/api/app/Providers/AppServiceProvider.php`, `apps/api/phpstan.neon` (`level: 8`)
- Teste: `apps/api/tests/Unit/StrictModelsTest.php`

**Interfaces:**
- Produz: `AppServiceProvider::configureModels(bool $production): void` (public static), chamado no `boot()` com `app()->isProduction()`. Não-produção: `Model::shouldBeStrict()`. Produção: `Model::preventLazyLoading()` + `Model::handleLazyLoadingViolationUsing()` que faz `Log::warning('lazy loading', ['model' => $model::class, 'relation' => $relation])` sem lançar exceção.

- [ ] **Passo 1: teste vermelho** em `tests/Unit/StrictModelsTest.php` (Unit não usa o TestCase do Laravel; usar `uses(Tests\TestCase::class)` no arquivo):
  - `it('makes models strict outside production')`: `configureModels(false)` → `Model::preventsLazyLoading()`, `Model::preventsSilentlyDiscardingAttributes()`, `Model::preventsAccessingMissingAttributes()` todos `true`.
  - `it('logs lazy loading in production instead of throwing')`: `Log::spy()`; `configureModels(true)`; invocar o callback estático protegido `Model::$lazyLoadingViolationCallback` via Reflection com `(new User, 'posts')` → não lança; `Log::shouldHaveReceived('warning')->with('lazy loading', ['model' => User::class, 'relation' => 'posts'])`; `Model::preventsAccessingMissingAttributes()` é `false`.
  - `afterEach`: `configureModels(false)`.
- [ ] **Passo 2:** `docker compose run --rm api ./vendor/bin/pest tests/Unit/StrictModelsTest.php` → FAIL `Call to undefined method ...configureModels()`.
- [ ] **Passo 3:** implementar `configureModels` conforme Interfaces e chamar no `boot()`.
- [ ] **Passo 4:** rodar o mesmo comando → PASS. `docker compose run --rm api composer test` → tudo verde (nenhum teste atual faz lazy loading).
- [ ] **Passo 5:** `phpstan.neon` → `level: 8` (atualizar o comentário de conferência). `docker compose run --rm api composer analyse`; corrigir só tipos (docblock/retorno/null-check) até `[OK] No errors`; `composer test` verde de novo.
- [ ] **Passo 6: commit (usuário)**
```
git add apps/api/app/Providers/AppServiceProvider.php
git add apps/api/tests/Unit/StrictModelsTest.php
git add apps/api/phpstan.neon
git commit -m "feat(api): models estritos (N+1 quebra teste, loga em prod) e larastan nível 8"
```
(+ um `git add` por arquivo que o Larastan 8 tiver pedido ajuste)

### Tarefa 2: Testes de arquitetura + rule + revisão + Tarefa 4 ajustada

**Arquivos:**
- Criar: `apps/api/tests/Arch/ArchTest.php`, `.claude/rules/arquitetura.md`
- Modificar: `apps/api/phpunit.xml` (testsuite `Arch` → `tests/Arch`), `.claude/skills/revisar-pr/SKILL.md`, `docs/superpowers/plans/2026-12-07-revenda-carros.md` (Tarefa 4 + mapa de arquivos), `docs/adr/0004-padrao-codigo-actions.md` (Status), `CLAUDE.md` (linha da rule no layout `.claude/`, se couber)

**Interfaces:**
- Consome: nada da Tarefa 1.
- Produz: suíte `Arch` rodando em `composer test`; rule `arquitetura.md`; Tarefa 4 com `App\Actions\Tenants\CreateTenant::handle(string $slug, string $name, string $adminEmail, string $adminName, string $adminPassword): Tenant`, chamada por `TenantCreate`.

- [ ] **Passo 1: testes** em `tests/Arch/ArchTest.php`:
  - `arch()->preset()->php();` e `arch()->preset()->security();`
  - `arch('controllers não acessam o banco direto')->expect('App\Http\Controllers')->not->toUse('Illuminate\Support\Facades\DB');`
  - `arch('actions são finais, com handle, sem HTTP')->expect('App\Actions')->toBeFinal()->toHaveMethod('handle')->not->toUse('Illuminate\Http');`
  - `arch('sem repositories')->expect('App')->not->toHaveSuffix('Repository');`
  - registrar a suíte `Arch` no `phpunit.xml`.
- [ ] **Passo 2:** `docker compose run --rm api ./vendor/bin/pest tests/Arch` → FAIL em `controllers não acessam o banco direto` apontando `App\Http\Controllers\Internal\HealthController` (prova que o teste morde).
- [ ] **Passo 3:** decisão: health check é infraestrutura, não regra de negócio → `->ignoring('App\Http\Controllers\Internal')` nessa expectativa, com comentário de uma linha dizendo o porquê. Se os presets apontarem algo em código existente, corrigir o código (não ignorar), salvo falso positivo justificado em comentário.
- [ ] **Passo 4:** `pest tests/Arch` → PASS; `composer test` → verde e listando a suíte Arch.
- [ ] **Passo 5: rule** `.claude/rules/arquitetura.md` com `paths: ["apps/api/app/**", "apps/api/routes/**"]`: as seções "Organização" e "Desempenho" da spec em frases imperativas curtas, citando ADR 0004 e o exemplo `app/Actions/Tenants/CreateTenant.php` (Tarefa 4).
- [ ] **Passo 6: `revisar-pr`** ganha o item 9 "Arquitetura e desempenho": regra em Action (não em controller/command), Eloquent sem Repository, Strategy só para fornecedor, sem abstração antes da 3ª repetição, listagem paginada com eager loading, trabalho lento em Job, cache com invalidação, `composer analyse` nível 8 limpo.
- [ ] **Passo 7: plano principal, Tarefa 4:** criar `app/Actions/Tenants/CreateTenant.php` (assinatura em Interfaces); `TenantCreate::handle()` só lê argumentos/`secret()`, chama a Action e imprime; o rollback em exceção fica na Action; testes do critério 1 passam a exercitar a Action (`tests/Feature/Tenancy/CreateTenantTest.php`) + um teste do comando. Atualizar o mapa de arquivos (`app/Actions/...`).
- [ ] **Passo 8:** ADR 0004 continua `Proposed` (vira `Accepted` quando o CI da Fase 5 rodar a suíte Arch e o exemplo existir). Registrar em `docs/BOOTSTRAP-STATE.md`: ADR 0004, plano concluído, próximo passo = Fase 5.
- [ ] **Passo 9: commit (usuário)**
```
git add apps/api/tests/Arch/ArchTest.php
git add apps/api/phpunit.xml
git add .claude/rules/arquitetura.md
git add .claude/skills/revisar-pr/SKILL.md
git add docs/superpowers/plans/2026-12-07-revenda-carros.md
git add docs/superpowers/plans/2026-12-08-padrao-codigo.md
git add docs/superpowers/specs/2026-12-08-padrao-codigo-design.md
git add docs/adr/0004-padrao-codigo-actions.md
git add docs/BOOTSTRAP-STATE.md
git commit -m "chore(api): testes de arquitetura, rule de Actions e Tarefa 4 com CreateTenant"
```
