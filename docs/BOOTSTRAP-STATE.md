# Estado do bootstrap
Fase concluída: 7 — BOOTSTRAP CONCLUÍDO (fase 5: entregas 1 a 4; 5 e 6 adiadas para o deploy)   Atualizado: 2026-12-10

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
- FRONTEND ADIADO (decisão do usuário 2026-12-08): nada de tokens, componentes ui-*, catálogo /_ui ou axe agora; a tentativa da Tarefa 3 foi descartada. Não retomar front sem pedido explícito
- execução: inline (sem subagentes); REGRA DO USUÁRIO: toda ferramenta via Docker, nunca instalar nada no host (inclui Node/npm, Playwright, k6)
- DEPLOY (decisão do usuário 2026-12-08): MANUAL por SSH, como no ~/server-stream (ver infra/k8s/x-deploy.sh lá); nenhuma credencial de servidor no GitHub; só o usuário faz deploy (outras pessoas entrarão no projeto); imagens no GHCR; chaves precisam ser recuperáveis se o PC morrer
- REQUISITO (usuário 2026-12-08): migrations de tenant precisam dizer quais matrizes passaram, quais falharam e onde. Proposta (aguarda OK): comando próprio que segue após falha, grava resultado por matriz no central, resumo + exit != 0, repetir só as falhas, matriz canário primeiro; deploy só troca o app se todas passarem. Entra na Tarefa 4
- TAREFA 4 FEITA 2026-12-08 (branch feat/tenancy, adiantada antes das entregas 4-6 por falta de servidor): CreateTenant, tenant:create, tenants:migrar, tabelas tenant users/locations/privacy_policies, matriz `demo` no seeder (dono@demo.local / password-demo)
- pendências da Tarefa 4 p/ produção: APP_BASE_DOMAIN e TENANCY_CANARY; texto jurídico de resources/legal/privacidade.md; dev antigo ainda tem o schema `tenant_padrao` sem uso
- APP_KEY agora cifra a senha MySQL de cada matriz: perdê-la ou trocá-la as deixa ilegíveis. Obrigatória no pacote sops/age com cópia em papel (entrega 4)
- USUÁRIOS DO BANCO (decisão do usuário 2026-12-08): matriz = SELECT/INSERT/UPDATE; `app` = dados do central; `migrator` = migrations e tenant:create (prod: só o serviço `manutencao` do stack.yml); `expurgo` = SELECT/DELETE só nas tabelas expurgáveis (criar na Tarefa 12, para 12 meses e pedido do titular). Consequência: Tarefas 7+ (excluir filial, foto) usam soft delete
- migrations das matrizes: sempre `tenants:migrar` (o `tenants:migrate` do pacote usa o usuário da matriz e falha)
- revisor/seguranca na Tarefa 4: corrigidos rollback, lock, seed só local/testing, safeError, limites. Abertos: usuários MySQL @'%' (restringir à rede data); anonimizar/excluir usuário da equipe e user_index (Tarefa 6+); telefone da filial é comercial (sem cifra); escapar o nome da loja ao renderizar a política (vitrine); divergência do plano: sem TenantTestCase/pdoAs, usa CleansTenants
- privacidade.md: campos [preencher] + advogado; falta registrar aceite e Termos (fatia da vitrine)
- conformidade: docs/CONFORMIDADE.md (2 riscos altos antes da vitrine: campos [preencher] gravados na política; expurgo prometido sem rotina)
- Tarefa 12: `expurgo` precisa de GRANT por tabela com o NOME EXATO de cada schema (curinga só vale em db.*): o migrator concede no CreateTenant e nas matrizes já existentes. Curinga em grant de banco está depreciado no MySQL 8.4 (afeta os grants do migrator numa versão futura)
- Depois do bootstrap: Tarefa 5 (identificação do tenant por sessão/host + tls-ask); branch feat/identificacao-tenant já existe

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
- apps/api/CLAUDE.md e AGENTS.md vieram do skeleton (Laravel Boost) — mesclar/limpar na Fase 4 (feito: não existem mais)
- rota /up do skeleton substituída por /health (fora do grupo web)
- SECRETS (decisão do usuário 2026-12-08): local = .env; produção = Docker secrets. API lê `X_FILE` → `X` no boot (app/Support/DockerSecrets.php, antes do .env). Fase 5: stack.yml declara secrets + `X_FILE`; `config:cache` só no start do container, nunca no build da imagem; nenhum segredo em `environment:`
- MAKEFILE (pedido do usuário, "por enquanto só isso"): `make up` (sobe tudo + migrate), `make down`, `make migrate` (central em database/migrations + tenant padrão `tenant_padrao` em database/migrations/tenant via DB_DATABASE). Na Tarefa 4 trocar o tenant padrão por tenant:create/tenants:migrate do stancl
- WEB: `docker compose run --rm web npm test|run lint|run typecheck|run build`; E2E `docker compose --profile tools run --rm e2e` (Playwright 1.64.1, sobe vitrine:4200 e painel:4300 do compose). Node 24 em container. Libs `ui`/`api-client` importadas do source (tsconfig paths). Fronteira por no-restricted-imports em cada eslint.config.js
- Fase 4: regra "tudo via Docker, nada instalado no host" vira rule em .claude/rules/ia-limites.md + comandos do CLAUDE.md só no formato `docker compose run --rm ...`

## Notas da Fase 4
- .claude/settings.json: hooks em Python (python3 do host; jq/gh não existem no host) em .claude/hooks/: guard_bash (rm recursivo forçado, git add/commit/push/..., DROP, migrate:fresh, down -v, docker stack, kubectl delete, .env — casa também texto dentro de string, falso positivo aceito), guard_files (Read|Edit|Write: .env; lockfile e migration commitada), post_edit (pint+pest relacionado | prettier+eslint+ng test --include), stop_suite (suíte do app com mudança; respeita stop_hook_active), session_start, pre_compact (grava seção "Checkpoint automático" no fim deste arquivo ou em docs/SESSION-STATE.md)
- testados por simulação (stdin) em 2026-12-08: guardas (ao vivo também), post_edit (API ~2,5 s, web ~5,6 s), stop, session_start. Falta teste ao vivo de RED bloqueando e de /compact (Fase 7)
- rules: tdd, api, dados-pessoais, migrations, infra, ia-limites. SEM frontend.md (front adiado)
- skills: nova-feature, revisar-pr, migration. deploy e incidente = Fase 5 (dependem do ambiente). nova-tela não (front adiado). Sem evals do skill-creator (procedimentos curtos)
- agents: revisor, seguranca. "pesquisa" não criado: o Explore nativo cobre
- CLAUDE.md raiz (56 linhas)

## Padrão de código (entre Fase 4 e 5, pedido do usuário 2026-12-08)
- ADR 0004 (Proposed → Accepted quando o CI da Fase 5 rodar a suíte Arch e CreateTenant existir): Actions + Eloquent direto, Strategy só p/ fornecedor, Model::shouldBeStrict fora de prod (prod loga N+1), Larastan 8
- spec/plano: docs/superpowers/{specs,plans}/2026-12-08-padrao-codigo*. Plano EXECUTADO: suíte Arch em tests/Arch (no composer test), rule .claude/rules/arquitetura.md, revisar-pr item 8, Tarefa 4 do plano principal reescrita com CreateTenant
- Fase 5: o CI só precisa rodar `composer test` (já inclui Arch) e `composer analyse` (nível 8)

## Para a Fase 5 (devops)
- PROXY REVERSO ainda NÃO existe (nem em dev): cada serviço expõe porta própria (4200, 4300, 8000). Fase 5 entrega o Caddy base no compose e no stack.yml: mesma origem (`/api/*`, `/broadcasting/auth`, `/app/*` → api/reverb; resto → vitrine ou painel por host), remove `X-Tenant-Host` vindo de fora, healthcheck. TLS on-demand por domínio de matriz + `tls-ask` continuam na Tarefa 15 (precisam do tenant)

## Fase 7 (verificação, 2026-12-10)
- `make ci` verde em cópia limpa (E2E 12/12); `make up` + `/health` ok; k6 local: 300 req, 0% erro, p95 17 ms (só `/health`, 10 VUs; não é número de escala); guard de push forçado bloqueou ao vivo; `revisor` rodado, porteiro exige-teste endurecido (casos em scripts/ci/test.sh)
- NÃO conferido: hook PreCompact ao vivo (`/compact`); se o job `exige-teste` é check obrigatório no ruleset; CI desta branch no GitHub
- Fora do checklist: telas 375/768/1280 (front adiado); rotas `/privacidade` e `/termos` não existem (fatia da vitrine); 4 itens "alta (antes de prod)" abertos em docs/SECURITY.md (TLS, backup, MFA, alertas)

## Maturidade DevOps (escala da skill devops): NÍVEL 1 em 2026-12-10
Docker + CI com porteiros, healthcheck e rolling no stack.yml, mas sem staging no ar (exigência do nível 2).

## Pendências que esperam o servidor
| Pendência | Como retomar |
|---|---|
| preparar o servidor e fazer o 1º deploy | docs/runbooks/deploy.md; `DEPLOY_SSH=user@ip PAINEL_HOST=painel.dominio sh scripts/deploy/deploy.sh <sha>` |
| conferir o job `publicar` (GHCR) na main após o merge; push real nunca testado | aba Actions do GitHub |
| smoke em staging | `curl -fsS http://<servidor>/health -H 'Host: <PAINEL_HOST>'` |
| carga em staging + porteiro de carga | `docker compose --profile tools run --rm -e BASE_URL=http://<PAINEL_HOST> k6`; depois job no ci.yml comparando com o baseline |
| carga de login simultâneo (meta em docs/SCALE.md) | com 20/min por IP, k6 de um IP só não mede: usar várias origens ou limite configurável só em staging |
| TLS | Tarefa 15 do plano docs/superpowers/plans/2026-12-07-revenda-carros.md |
| preview por PR, dry-run de migration, deploy automático | sem comando ainda: desenhar com `/devops:devops` quando o staging existir |
| logs estruturados, /metrics, Sentry, uptime externo, alertas, runbooks | sem comando ainda: `/devops:devops` (entrega 5) no primeiro deploy |
| backup com restore testado | sem comando ainda: `/devops:devops` com o servidor, antes de prod |
| skills deploy e incidente | `/skill-creator:skill-creator` depois do 1º deploy real |
| deploy por outra pessoa | `lucasmunizb` está fixo em scripts/deploy/deploy.sh e no runbook: parametrizar |
| apps/api e apps/web com README padrão do framework (o do web manda `ng serve` no host); SCALE.md descreve CI aspiracional; defaults de upstream do Caddy (painel:80, vitrine:4000) sem override no stack.yml | baixo; os upstreams fecham com as imagens de vitrine/painel |
| healthcheck de api/vitrine/painel no compose de dev | ainda sem; `make up` não espera por eles |

## Pendências do usuário
- API de consulta por placa/chassi: usuário vai validar custo (SERPRO vs intermediário) — não bloqueia a fatia 1

## Verificado na doc
- hooks, permissions, rules (paths), agents, skills: code.claude.com/docs/en/{hooks,permissions,memory,sub-agents,skills} em 2026-12-08

## Notas da Fase 5
- branch: infra/imagem-prod
- ENTREGA 1 (imagem prod) FEITA 2026-12-08: infra/docker/api.Dockerfile (+ .dockerignore allowlist, api-entrypoint.sh, api-healthcheck.sh). **php:8.4-fpm-alpine** pinado por digest + `apk upgrade`, fpm :9000 como www-data, código só leitura, HEALTHCHECK = cgi-fcgi chamando /health (exige status ok). Entrypoint faz config/route:cache no start. Mesma imagem para queue/scheduler (command trocado; no stack, sobrescrever o healthcheck deles). 199 MB. Testado: healthy com DB_PASSWORD_FILE, unhealthy com Redis quebrado, fila (job DONE, SIGTERM exit 0), scheduler
- DECISÃO DO USUÁRIO 2026-12-08: FrankenPHP DESCARTADO (Go dentro da API; go-jose v3 com HIGH sem correção). API = php-fpm puro; o Caddy de borda fala FastCGI direto com ele (sem nginx). Caddy fica na borda pelo on-demand TLS por domínio de matriz (nginx não tem nativo); rate limit de login no Laravel, cache da vitrine no Redis
- infra/caddy/Caddyfile (entrega 1: só API): forma expandida do php_fastcgi SEM try_files (Caddy não tem o código): `rewrite * /index.php?{query}` + `transport fastcgi { root /app/public; split .php }`. Testado com caddy:2.11.9-alpine: /health 200, /api/x 404 do Laravel (REQUEST_URI original chega), / 404 do Caddy
- VULNERABILIDADES: Trivy na imagem da API = ZERO em todas as severidades (SO + composer). CI: Trivy `--ignore-unfixed --severity HIGH,CRITICAL` barra; Dependabot (docker) semanal; rebuild periódico pega apk upgrade. caddy:2-alpine oficial tem achados (7 HIGH com correção + binário Go) → entrega 2 faz imagem própria com apk upgrade e entra no mesmo porteiro
- bug corrigido com teste: DockerSecrets::load() rodava 2× no config:cache e derrubava o boot; agora idempotente
- trusted proxies: com FastCGI o Caddy manda o IP real em REMOTE_ADDR (não precisa de X-Forwarded no Laravel); só volta a importar se houver Cloudflare na frente do Caddy (aí `trusted_proxies` no Caddy)
- pm.max_children = 5 (padrão da imagem): ajustar pelo k6 em staging

- ENTREGA 2 (borda Caddy) FEITA 2026-12-08: infra/docker/caddy.Dockerfile (binário recompilado com x/net 0.62.0, CVE-2026-78661; Trivy HIGH/CRITICAL = 0; não-root), infra/caddy/ (Caddyfile + api-{fastcgi,http}.caddy), `make test-caddy`, stack.yml (serviços testados via compose com as imagens de prod: todos healthy, /health 200, migrate ok; comportamento de Swarm (rolling, rollback, mode host, secrets external) ainda não testado). Borda de dev coberta por apps/web/e2e/borda.spec.ts. Dev: borda em :8090 (8080 é da Evolution API do usuário)
- :8081 = porta interna do Caddy (SSR e tls-ask; php-fpm não fala HTTP). Nunca publicar
- pendências da borda: imagens de prod de vitrine/painel e serviço reverb (502 até lá); TLS (Tarefa 15; sem HTTPS o cookie Secure não funciona em staging); CSP por app; `security.allowedHosts` do build da vitrine vazio (domínios de matriz são dinâmicos: resolver na imagem da vitrine); senha no Redis (hoje só rede internal); usuário `app` precisa de permissão de criar schema/usuário em prod (Tarefa 4)
- CI deve rodar `make test-caddy` e Trivy nas duas imagens (api, caddy)

- ENTREGA 3 (CI) FEITA 2026-12-08: .github/workflows/ci.yml (gitleaks, semgrep p/default, API, web, borda, Trivy api+caddy, E2E) + dependabot.yml (cooldown 7d). Passos rodados localmente e actionlint ok; AINDA NÃO rodou no GitHub; jobs api, web, borda e e2e passaram em simulação local (cópia limpa, UID 1001, MySQL novo)
- `make ci` / `make ci-*` (o ci.yml chama os mesmos alvos) e `make teste` (:8091, dono@demo.local/password-demo); overlay compose.teste.yml, MySQL em tmpfs
- porteiro `exige-teste` (scripts/ci/exige-teste.sh, heurística por arquivo); imagens do compose de dev e php-dev pinadas por digest
- dependabot: conferir se detecta api.Dockerfile e stack.yml (doc não diz)
- fora do CI até a entrega de CD (sem servidor): push GHCR, preview, deploy staging + smoke, porteiro de carga, dry-run de migration (sem migration de tenant ainda), qualidade/Sonar
- npm audit: 7 moderadas no web (porteiro barra só high+)
- `main` protegida por ruleset (PR, checks obrigatórios e atualizados, histórico linear, sem force push), conferido pela API pública em 2026-12-09; ADR 0004 Accepted

## Entrega 4 (CD) — 2026-12-09, branch infra/cd-staging
- job `publicar` (push na main → GHCR por SHA); scripts/deploy/{deploy,remote,test}.sh (`make test-deploy`, dentro de ci-borda); docs/runbooks/deploy.md
- dependabot: ignora majors presas e Playwright (atualizar pacote + imagem juntos, à mão)
- NÃO testado: push real no GHCR e deploy em servidor. Pendente sem servidor: smoke em staging, porteiro de carga, preview, TLS
- staging e prod no mesmo nó colidem na porta 80
- mudar prod-users.sh exige renomear o config `mysql_users` (configs do Swarm são imutáveis)
- usuário: fechar os PRs abertos do Dependabot (mysql 26.7, php 8.6, typescript 7, playwright, node 26, @types/node 26)

## Tarefa 5 (identificação do tenant) — 2026-12-10, branch feat/identificacao-tenant
- grupos de rota `painel` (sessão + auth) e `vitrine` (host) em bootstrap/app.php; rotas em routes/tenant-api.php; `tls-ask`; `tenant:domain-add`
- Tarefa 6: instalar Sanctum (`painel` usa o guard web por ora); login fica FORA do grupo painel, grava `tenant_id` e regenera a sessão
- Tarefa 11/12: throttle na vitrine (o SSR concentra o IP: decidir a chave), cache host→matriz e medir com k6 (2 consultas ao central por request, sem número)
- Tarefa 15: todo listener público novo do Caddy precisa remover `X-Tenant-Host` (e ter caso no make test-caddy)
- Usuário (2026-12-10) pediu que a rede interna não baste para trocar a matriz. Desenho aplicado: X-Tenant-Host só com o segredo `ssr_token`; tls-ask só do próprio Caddy
- REGRA: na rede `app` só entram o Caddy e os serviços da imagem da API. Quem alcança o FastCGI executa código na API
- Tarefa do Reverb (a decidir): como a API publica nele sem pô-lo na rede `app`: (a) broadcast só pela fila, com `queue` + `reverb` numa rede própria, ou (b) API → Reverb passando pelo Caddy
- Tarefa 6: testar login + 2ª requisição com SESSION_DRIVER=redis (testes usam array; CacheTenancyBootstrapper ativo)
- Tarefas 13/14: o SSR manda `X-Ssr-Token` só do servidor; em dev, mesmo `SSR_TOKEN` na vitrine e na API
- URL do painel admin da plataforma (e `www`): reservar como o host do painel
- dívida do revisor: corrida no AddDomain (unique vira QueryException); Eloquent direto no TlsAskController (ADR 0004); `primary_domain` fica no JSON `data` (plano pede coluna), e lê-lo numa matriz que nunca o teve lança exceção (models estritos)
- k6 não rodado nas rotas novas (o script só cobre /health)
- `composer audit` (2026-12-10): 2 falsos positivos em laravel/framework 13.46.0 (faixas do feed com `|` no lugar de `,`; conferido nos GHSA); ignorados por ID em composer.json (`config.policy`); remover quando o feed corrigir

## Tarefa 6 (login da equipe, só API) — 2026-12-10, branch feat/login-equipe
- POST /api/v1/auth/login (grupo web + throttle:login 5/min por IP+e-mail), logout e GET /api/v1/me (grupo painel), GET /sanctum/csrf-cookie
- Sanctum instalado só pelo csrf-cookie: guard `web`, sem statefulApi/auth:sanctum, sem config publicada e sem personal_access_tokens (mesma origem)
- cookie de sessão agora é `Secure` por padrão (config/session.php). Em http só funciona em localhost/*.localhost no Chrome/Firefox; o curl não guarda o cookie
- fluxo real conferido no `make teste` (Redis + Caddy): 419 sem CSRF, login 204, me 200, logout, me 401
- throttle por IP+e-mail depende do IP real: prod ok (FastCGI + `mode: host`); com Cloudflare/balanceador na frente, configurar `trusted_proxies` no Caddy; no dev e no `make teste` (transporte http) todos dividem o IP do Caddy
- quando o front vier: o E2E usa http://caddy e http://painel, onde o cookie `Secure` não volta; definir SESSION_SECURE_COOKIE=false só no ambiente de E2E
- matriz suspensa não bloqueia login (ainda não existe status de matriz: entra com o painel da plataforma)
- não rodar o `revisor` junto com outra suíte: os dois usam o banco `testing` e colidem
- limite só por IP FEITO: 20/min por IP, além de 5/min por IP+e-mail (tentativa barrada não conta em nenhum)
- k6 do login FEITO: `make teste && make carga-login` (15 logins, p95 177 ms contra meta de 800 em 2026-12-10; dev, não é número de escala). Repetir em menos de 1 min dá 429
- seed corrigido: manager@demo.local e seller@demo.local não tinham `user_index` e não entravam. Todo cadastro futuro de usuário precisa gravar o índice
- armadilha: cada `make` gera APP_KEY novo; `run` no projeto de teste sem `--no-deps` recria a API e a senha MySQL da matriz deixa de valer
- papéis (role) ainda sem Policy: pausado junto com a lógica de negócio

## Próximo passo exato
- CI DESLIGADO até iniciar a produção (usuário, 2026-12-10): jobs só rodam com a variável do repositório CI_ATIVO=true. Até lá o porteiro é `make ci` local antes de cada merge. Sem CI não há imagem no GHCR (deploy depende disso)
- LÓGICA DE NEGÓCIO PAUSADA (usuário, 2026-12-10): ele ainda vai desenhar o banco e a estrutura. NÃO iniciar a Tarefa 7 em diante (nem papéis/Policy) sem o desenho dele; o plano atual pode mudar
- Bootstrap encerrado, Tarefas 5 e 6 feitas
- Front do login (Passo 4 da Tarefa 6: tela, AuthService, guard, E2E) PENDENTE: front adiado, só com pedido explícito
- SEM SERVIDOR até o teste real do projeto (usuário, 2026-12-10): nada que dependa de servidor trava as tarefas
- OBSERVABILIDADE (entrega 5, inclusive logs estruturados) adiada para o deploy (usuário, 2026-12-10)
- PAINEL ADMIN DA PLATAFORMA (pedido do usuário 2026-12-10; fatia própria, brainstorming antes), numa URL própria: servidor, containers, CPU, RAM, requisições da API, logs, alertas de bots e invasão, faturamento e controle dos clientes (matrizes), tamanho das databases
- Usuário trará depois os dados do MVP do CRM (fatia própria, brainstorming novo)
