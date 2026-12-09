---
paths:
  - "apps/api/database/migrations/**"
---
# Migrations

- Um seeder só: testes, CI e `make teste` usam o `DatabaseSeeder` do app (nada de seeder paralelo de teste). Tabela nova ganha linhas nele (por factory ou Action) (o `SeederTest` falha com tabela vazia).
- Uma mudança por migration (o MySQL não desfaz DDL).
- Append-only: migration já commitada não se edita (o hook bloqueia). Corrigir = migration nova.
- Duas pastas: `database/migrations` (central: tenants, domínios, FIPE, usuários da plataforma) e `database/migrations/tenant` (dados da matriz). Escolha pela pergunta "isso pertence a uma matriz?".
- Expand/contract: adicionar coluna nullable → deploy → backfill → usar → só depois remover a antiga, em deploy separado. Nunca renomear/dropar coluna em uso no mesmo deploy.
- Índice novo só com a query que o justifica (EXPLAIN) citada no PR.
- `down()` existe e funciona, mas rollback em produção é por nova migration.
- Procedimento completo: skill `migration`.
