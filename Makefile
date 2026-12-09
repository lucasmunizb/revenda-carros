# Tudo roda em container; nada é instalado no host.
.PHONY: up down migrate test-caddy

TENANT_DB  ?= tenant_padrao
CENTRAL_DB := $(shell grep -E '^DB_DATABASE=' apps/api/.env 2>/dev/null | cut -d= -f2)
DB_HOST    := $(shell grep -E '^DB_HOST=' apps/api/.env 2>/dev/null | cut -d= -f2)
MYSQL      := docker compose exec -T -e MYSQL_PWD=root mysql mysql -uroot
# Uma execução por banco: aplica as migrations e mostra o status de cada uma.
MIGRATE_IN  = docker compose --progress quiet run --rm $(1) api sh -c 'php artisan migrate --force $(2) && echo && php artisan migrate:status $(2)'

STEP = printf '\n\033[1;34m━━ %s\033[0m\n'
INFO = printf '\033[0;36m   %s\033[0m\n'
OK   = printf '\033[1;32m✔ %s\033[0m\n'
FAIL = printf '\033[1;31m✘ %s\033[0m\n'

## Sobe todos os serviços e roda as migrations
up:
	@$(STEP) "[1/3] Subindo serviços e aguardando healthchecks"
	@$(INFO) "serviços: mysql, redis, api, vitrine, painel, caddy"
	@docker compose up -d --wait --remove-orphans \
		|| { $(FAIL) "[1/3] serviços não subiram — logs abaixo"; docker compose ps -a; docker compose logs --tail=30; exit 1; }
	@$(OK) "[1/3] serviços de pé"
	@$(STEP) "[2/3] Migrations"
	@$(MAKE) --no-print-directory migrate || { $(FAIL) "[2/3] migrations falharam (erro acima)"; exit 1; }
	@$(STEP) "[3/3] Verificação"
	@docker compose ps --format 'table {{.Service}}\t{{.Status}}\t{{.Ports}}'
	@printf '\n'; curl -fsS localhost:8000/health && printf '\n' \
		|| { $(FAIL) "[3/3] /health falhou"; exit 1; }
	@$(OK) "[3/3] tudo de pé"
	@$(INFO) "API      http://localhost:8000/health"
	@$(INFO) "Vitrine  http://localhost:4200"
	@$(INFO) "Painel   http://localhost:4300"
	@$(INFO) "Borda    http://painel.localhost:8090 (painel) · http://loja.localhost:8090 (vitrine)"

## Derruba todos os serviços (inclusive os do profile tools)
down:
	@$(STEP) "Derrubando todos os serviços"
	@docker compose --profile tools down --remove-orphans
	@$(OK) "serviços derrubados"

## Migrations: central (database/migrations) e tenant padrão (database/migrations/tenant)
# shortcut: tenant padrão = schema fixo com o usuário app; na Tarefa 4 vira `tenant:create` + `tenants:migrate` (stancl) com usuário MySQL próprio.
migrate:
	@$(STEP) "migrate [1/3] CENTRAL"
	@$(INFO) "banco: $(CENTRAL_DB)  host: $(DB_HOST)  pasta: database/migrations"
	@$(call MIGRATE_IN,,) || { $(FAIL) "CENTRAL ($(CENTRAL_DB)) falhou — erro acima"; exit 1; }
	@$(OK) "CENTRAL ($(CENTRAL_DB)) ok"
	@$(STEP) "migrate [2/3] Garantindo o banco do tenant padrão"
	@$(INFO) "banco: $(TENANT_DB)  host: $(DB_HOST)"
	@$(MYSQL) -e "CREATE DATABASE IF NOT EXISTS \`$(TENANT_DB)\`; GRANT ALL PRIVILEGES ON \`$(TENANT_DB)\`.* TO 'app'@'%';" \
		|| { $(FAIL) "não consegui criar/permitir o banco $(TENANT_DB) — erro acima"; exit 1; }
	@$(OK) "banco $(TENANT_DB) pronto"
	@$(STEP) "migrate [3/3] TENANT padrão"
	@$(INFO) "banco: $(TENANT_DB)  host: $(DB_HOST)  pasta: database/migrations/tenant"
	@$(call MIGRATE_IN,-e DB_DATABASE=$(TENANT_DB),--path=database/migrations/tenant) \
		|| { $(FAIL) "TENANT ($(TENANT_DB)) falhou — erro acima"; exit 1; }
	@$(OK) "TENANT ($(TENANT_DB)) ok"

## Regras da borda (roteamento, bloqueios, cabeçalhos) contra upstreams falsos
CADDY_TEST := docker compose -f infra/caddy/test/compose.yml
test-caddy:
	@$(CADDY_TEST) build -q caddy
	@$(CADDY_TEST) run --rm tests; s=$$?; $(CADDY_TEST) down; exit $$s
