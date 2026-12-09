---
name: migration
description: Como criar e aplicar migrations no revenda-carros (multi-tenant stancl, um schema MySQL por matriz) — central × tenant, expand/contract, comandos via Docker. Use sempre que for criar tabela, coluna, índice, mudar schema, rodar migrate, ou quando aparecer "migration", "tabela", "coluna", "schema", "banco do tenant".
---

# Migration

## 1. Central ou tenant?
- **Central** (`apps/api/database/migrations`): tenants, domínios, usuários da plataforma, tabela `fipe`, jobs/cache. Um banco só.
- **Tenant** (`apps/api/database/migrations/tenant`): tudo que pertence a uma matriz (filiais, veículos, leads, equipe). Roda em cada schema de matriz.
Na dúvida: "se eu apagar esta matriz, este dado vai junto?" Sim → tenant.

## 2. Criar (no container)
```
docker compose run --rm api php artisan make:migration <nome>                          # central
docker compose run --rm api php artisan make:migration <nome> --path=database/migrations/tenant  # tenant
```
Teste primeiro (`.claude/rules/tdd.md`): o teste de feature que precisa da tabela falha, aí a migration nasce.

## 3. Regras
- Append-only: migration commitada não se edita; o hook bloqueia. Erro → migration nova.
- Expand/contract em mudança que quebra: (1) adiciona nullable/nova coluna, (2) código escreve nas duas, (3) backfill em job, (4) código lê da nova, (5) remove a antiga — cada fase num deploy.
- Campo pessoal: ver `.claude/rules/dados-pessoais.md` (cast `encrypted`, hash para busca).
- Índice: cite a query e o EXPLAIN no PR.

## 4. Aplicar localmente
`make migrate`: central e depois todas as matrizes (`php artisan tenants:migrar`), que segue após falha, grava o resultado em `tenant_migration_runs` e sai com erro se alguma não passar. `--so-falhas` repete só essas; `--canario=<slug>` (ou `TENANCY_CANARY`) migra uma primeiro. Não use `tenants:migrate` direto: para no primeiro erro.
Uma mudança por migration: o MySQL não desfaz DDL, e uma migration pela metade não repete.

## 5. Nunca
`migrate:fresh`, `db:wipe`, `DROP` manual: o hook bloqueia. Banco local quebrado → peça ao usuário.
