# revenda-carros

SaaS para revendas de carros: vitrine pública por loja, estoque e painel/CRM da equipe.
Multi-tenant: tenant = matriz (com filiais), um schema MySQL por matriz, com usuário MySQL próprio.
Dados pessoais de clientes (LGPD: matriz controladora, plataforma operadora) e pagamento via gateway.

## Stack
Laravel 13 (PHP 8.4) API + Reverb · stancl/tenancy 3.10 · MySQL 8.4 · Redis · Angular 22 (vitrine SSR, painel SPA) · Docker (Swarm em prod).
Decisões: `docs/adr/`. Padrão de código (Actions, sem Repository, N+1 quebra teste): ADR 0004 + `.claude/rules/arquitetura.md`.

## Comandos (tudo em container; nada instalado no host)
| O quê | Comando |
|---|---|
| subir tudo + migrations | `make up` (derrubar: `make down`) |
| migrations (central + todas as matrizes) | `make migrate` |
| testes API | `docker compose run --rm api composer test` |
| lint / tipos API | `docker compose run --rm api composer lint` · `composer analyse` |
| CI completo, local (banco isolado) | `make ci` |
| ambiente de teste populado (8091) | `make teste` (derrubar: `make teste-down`) |
| testes da borda (Caddy) | `make test-caddy` |
| testes web | `docker compose run --rm web npm test` |
| lint / tipos web | `docker compose run --rm web npm run lint` · `npm run typecheck` |
| E2E | `docker compose --profile tools run --rm e2e` |
| carga (k6 smoke) | `docker compose --profile tools run --rm k6` |
| deploy (manual, só o dono) | `docs/runbooks/deploy.md` (ainda sem servidor) |

Portas locais: API 8000 (`/health`), vitrine 4200, painel 4300, borda 8090 (`painel.localhost` / `<loja>.localhost`).

## Layout
```
apps/api/        Laravel (database/migrations = central, database/migrations/tenant = por matriz)
apps/web/        Angular: projects/vitrine, projects/painel, projects/ui, projects/api-client; e2e/
infra/           Dockerfiles, Caddy (borda) e init do MySQL
scripts/load/    k6
docs/            adr/, superpowers/specs|plans, SCALE.md, EXAMPLE-TDD.md, BOOTSTRAP-STATE.md
.claude/         hooks, rules, skills (nova-feature, revisar-pr, migration), agents (revisor, seguranca)
```

## Escala
Degrau 2 (local). Número de escala: ainda não medido. Ver `docs/SCALE.md`.

## Leitura sob demanda
- Design e planos: `docs/superpowers/specs/`, `docs/superpowers/plans/`
- Exemplo de TDD: `docs/EXAMPLE-TDD.md`
- Estado do bootstrap: `docs/BOOTSTRAP-STATE.md`
- Runbooks: `docs/runbooks/`

## Workflow — TDD estrito, sempre nesta ordem
1. RED: escreva o teste que descreve o comportamento. Rode. Confirme que FALHA.
2. GREEN: código mínimo para passar. Rode. Confirme que PASSA.
3. REFACTOR: limpe sem mudar comportamento. Rode de novo.
Nunca escreva implementação antes do teste. Nunca ajuste o teste para caber na implementação.
Toda mudança nasce em branch; main é protegida; o CI é o porteiro; staging antes de prod.
Front: mobile-first, 375px primeiro, tokens antes de telas (ver skill frontend-ux). Front está adiado: só com pedido explícito.
Tarefa longa: estado em docs/, checkpoint e /clear entre etapas — não acumular contexto.
Git: o agente não commita; entrega `git add` (um arquivo por linha) + `git commit` prontos.
