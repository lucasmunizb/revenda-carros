# Estado do bootstrap
Fase concluída: 2   Próxima: 3 (esqueleto, em andamento)   Atualizado: 2026-12-08

## Decisões tomadas (não reperguntar)
- produto: SaaS para revendas de carros — vitrine pública, estoque, painel da loja/CRM
- multi-tenant: SIM. Descartado banco único com `tenant_id`. DECIDIDO: 1 container de banco, 1 banco/schema por tenant, com credencial própria por tenant (app compartilhado)
- pagamento: via gateway; dado de cartão nunca passa pelo servidor (gateway a escolher)
- infra: servidor próprio no Brasil, Docker Swarm, proxy interno que roteia por tenant
- banco: MySQL
- time: 2 pessoas (usuário + 1)
- stack DECIDIDA (opção A): Laravel API + Reverb (WebSocket) + Angular (SSR na vitrine pública, SPA no painel/CRM); multi-tenant via stancl/tenancy (schema + usuário MySQL por tenant). Rejeitadas: Go+Angular (25 pts: infraestrutura feita à mão, NF-e fraca em Go), Livewire (37 pts, mas não atende o requisito de front rico/app mobile)
- login da equipe/admin: sim
- dados pessoais de clientes: sim (LGPD)
- pagamento online: sim
- NF-e: no futuro (fora da 1ª fatia)
- CI: GitHub Actions (padrão)

- domínio: tenant = matriz; filiais (showroom, estoque local) + garagem opcional da matriz; veículo tem 1 local; usuário pertence a 1 só matriz
- domínio próprio por matriz (Caddy on-demand TLS), painel em domínio único
- LGPD: matriz controladora, plataforma operadora, lead expira em 12 meses (validar com advogado)
- FIPE: UMA tabela `fipe` no central (carros, motos, caminhões, com preço da referência atual), atualizada por job mensal que varre a FIPE inteira; sem histórico; consulta por placa/chassi = fatia futura (SERPRO ou intermediário, via interface trocável)
- escala: cenários 10/50/100 matrizes, 1–3 filiais → docs/SCALE.md (degrau 1, nada medido)
- versões conferidas 2026-12-07: Laravel 13 + PHP 8.4, Angular 22, stancl/tenancy 3.10.1 (PermissionControlledMySQLDatabaseManager), Reverb, MySQL 8.4 LTS
- LGPD: 12 meses confirmado pelo usuário
- skill "4 agentes": descartada pelo usuário
- plano APROVADO 2026-12-08: mesma origem mantida (serve p/ prod); anti-bot honeypot→Turnstile→captcha conforme gatilho; fotos só via Storage::disk('media') (local no MVP, S3-compatível BR em prod)
- execução: inline (sem subagentes); REGRA DO USUÁRIO: toda ferramenta via Docker, nunca instalar nada no host (inclui Node/npm, Playwright, k6)

## Criado nesta fase
- docs/BOOTSTRAP-STATE.md
- docs/superpowers/specs/2026-12-07-revenda-carros-design.md (APROVADO 2026-12-07)
- docs/adr/0001-multi-tenant-schema-por-matriz.md (Proposed)
- docs/adr/0002-stack-laravel-reverb-angular.md (Proposed)
- docs/adr/0003-monorepo.md (Proposed) — monorepo apps/api, apps/web, infra, docs; sem Nx

- docs/superpowers/plans/2026-12-07-revenda-carros.md (aguardando revisão do usuário)

## Notas da Fase 3
- API: `docker compose run --rm api composer test|lint|analyse` (Pest 5.4/PHPUnit 13, Pint, Larastan nível 6). Testes usam MySQL real, banco `testing` (infra/mysql/init.sql)
- imagem dev/CI: infra/docker/php-dev.Dockerfile (php:8.4-cli + pdo_mysql, pcntl, redis 6.3.0). Prod = Fase 5
- apps/api/CLAUDE.md e AGENTS.md vieram do skeleton (Laravel Boost) — mesclar/limpar na Fase 4
- rota /up do skeleton substituída por /health (fora do grupo web)
- SECRETS (decisão do usuário 2026-12-08): local = .env; produção = Docker secrets. API lê `X_FILE` → `X` no boot (app/Support/DockerSecrets.php, antes do .env). Fase 5: stack.yml declara secrets + `X_FILE`; `config:cache` só no start do container, nunca no build da imagem; nenhum segredo em `environment:`
- MAKEFILE (pedido do usuário, "por enquanto só isso"): `make up` (sobe tudo + migrate), `make down`, `make migrate` (central em database/migrations + tenant padrão `tenant_padrao` em database/migrations/tenant via DB_DATABASE). Na Tarefa 4 trocar o tenant padrão por tenant:create/tenants:migrate do stancl
- WEB: `docker compose run --rm web npm test|run lint|run typecheck|run build`; E2E `docker compose --profile tools run --rm e2e` (Playwright 1.64.1, sobe vitrine:4200 e painel:4300 do compose). Node 24 em container. Libs `ui`/`api-client` importadas do source (tsconfig paths). Fronteira por no-restricted-imports em cada eslint.config.js
- Fase 4: regra "tudo via Docker, nada instalado no host" vira rule em .claude/rules/ia-limites.md + comandos do CLAUDE.md só no formato `docker compose run --rm ...`

## Pendências do usuário
- API de consulta por placa/chassi: usuário vai validar custo (SERPRO vs intermediário) — não bloqueia a fatia 1

## Próximo passo exato
- Fase 3: Tarefas 1 e 2 FEITAS (2026-12-08). Próxima: Tarefa 3 — carregar frontend-ux (tokens + ui-*), depois k6 smoke via Docker (grafana/k6).
- Tarefas 4–16 só depois das fases 4–7 do bootstrap
- Usuário trará depois os dados do MVP do CRM (fatia própria, brainstorming novo)
