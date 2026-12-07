# Estado do bootstrap
Fase concluída: 2   Próxima: 3 (esqueleto)   Atualizado: 2026-12-07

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

## Criado nesta fase
- docs/BOOTSTRAP-STATE.md
- docs/superpowers/specs/2026-12-07-revenda-carros-design.md (APROVADO 2026-12-07)
- docs/adr/0001-multi-tenant-schema-por-matriz.md (Proposed)
- docs/adr/0002-stack-laravel-reverb-angular.md (Proposed)
- docs/adr/0003-monorepo.md (Proposed) — monorepo apps/api, apps/web, infra, docs; sem Nx

- docs/superpowers/plans/2026-12-07-revenda-carros.md (aguardando revisão do usuário)

## Pendências do usuário
- skill dos "4 agentes" não está instalada — usuário vai informar o nome ou o plugin
- API de consulta por placa/chassi: usuário vai validar custo (SERPRO vs intermediário) — não bloqueia a fatia 1

## Próximo passo exato
- Usuário revisa o plano (seção "Decisões deste plano": mesma origem em vez de api.*/ws.*, anti-bot sem captcha, fotos via Caddy) e escolhe execução
- Fase 3 = Tarefas 1–3 do plano (Parte A). Carregar só frontend-ux (Tarefa 3) e escalabilidade-piramide (k6)
- Tarefas 4–16 só depois das fases 4–7 do bootstrap
- Usuário trará depois os dados do MVP do CRM (fatia própria, brainstorming novo)
