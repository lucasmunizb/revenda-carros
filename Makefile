# Tudo roda em container; nada é instalado no host.
.PHONY: up down migrate test-caddy teste teste-down carga-login ci ci-seguranca ci-api ci-web ci-borda ci-imagens ci-e2e publicar test-deploy

MYSQL      := docker compose exec -T -e MYSQL_PWD=root mysql mysql -uroot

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

## Migrations: central e depois cada matriz (relata quais passaram, quais falharam e onde)
migrate:
	@$(STEP) "migrate [1/3] permissões do MySQL de dev"
	@$(MYSQL) < infra/mysql/init.sql || { $(FAIL) "não consegui aplicar infra/mysql/init.sql"; exit 1; }
	@$(STEP) "migrate [2/3] CENTRAL"
	@docker compose --progress quiet run --rm api sh -c 'php artisan migrate --database=migrator --force && echo && php artisan migrate:status --database=migrator' \
		|| { $(FAIL) "CENTRAL falhou — erro acima"; exit 1; }
	@$(STEP) "migrate [3/3] MATRIZES"
	@docker compose --progress quiet run --rm api php artisan tenants:migrar \
		|| { $(FAIL) "alguma matriz falhou — ver acima; repetir: php artisan tenants:migrar --so-falhas"; exit 1; }
	@$(OK) "migrations ok"

## Regras da borda (roteamento, bloqueios, cabeçalhos) contra upstreams falsos
CADDY_TEST := docker compose -f infra/caddy/test/compose.yml
test-caddy:
	@$(CADDY_TEST) build -q caddy
	@$(CADDY_TEST) run --rm tests && \
	 { $(CADDY_TEST) exec -T caddy wget -qO- http://127.0.0.1:8081/internal/tls-ask | grep -q 'api uri=/internal/tls-ask .*remote=\[127\.0\.0\.1\]' \
	   && echo 'ok   tls-ask pelo próprio Caddy' || { echo 'FAIL tls-ask pelo próprio Caddy'; false; }; }; \
	 s=$$?; $(CADDY_TEST) down; exit $$s

## Ambiente de teste (CI e testes manuais): projeto compose à parte, MySQL em memória, nunca o banco de dev.
export UID := $(shell id -u)
export GID := $(shell id -g)
export TESTE_APP_KEY := base64:$(shell head -c32 /dev/urandom | base64)
OVERLAY := -f docker-compose.yml -f compose.teste.yml
TESTE   := TESTE_PORT=8091 docker compose -p revenda-teste $(OVERLAY)
CI      := docker compose -p revenda-ci $(OVERLAY)
SEED    := sh -c 'php artisan migrate --database=migrator --force && php artisan db:seed --force'

## Sobe o ambiente de teste do zero, migrado e populado (precisa de `make up` ao menos uma vez antes, p/ dependências)
teste:
	@$(TESTE) up -d --build --wait --force-recreate mysql redis api vitrine painel caddy
	@$(TESTE) exec -T api $(SEED)
	@$(OK) "ambiente de teste de pé (dados novos a cada 'make teste')"
	@$(INFO) "Painel   http://painel.localhost:8091"
	@$(INFO) "Vitrine  http://loja.localhost:8091"
	@$(INFO) "login    dono@demo.local / password-demo"

teste-down:
	@$(TESTE) --profile tools down --remove-orphans

## Carga do login contra o `make teste` de pé. Uma vez por minuto: o rate limit barra a repetição.
carga-login:
	@$(TESTE) --profile tools run --rm --no-deps k6 run /scripts/login.js

## Porteiros do CI. O ci.yml chama estes mesmos alvos.
# shortcut: Dependabot não vê estas imagens; atualizar à mão.
GITLEAKS := ghcr.io/gitleaks/gitleaks:v8.30.1@sha256:c00b6bd0aeb3071cbcb79009cb16a60dd9e0a7c60e2be9ab65d25e6bc8abbb7f
SEMGREP  := semgrep/semgrep:1.187.0@sha256:0c8dfa7aa1ca8c50233ec9110e8cd88d139dedd603d56507493f74c6f4b3e062
TRIVY    := aquasec/trivy:0.77.0@sha256:6c905f47039ccead7e05e9c452b9a880e02d5a410d7eb6b70fa71fd9f7f54a36
TRIVY_RUN = docker run --rm -v /var/run/docker.sock:/var/run/docker.sock $(TRIVY) image --ignore-unfixed --severity HIGH,CRITICAL --exit-code 1
# derruba o projeto de CI ao sair, com sucesso ou falha
CLEANUP   = set -e; trap 's=$$?; [ $$s = 0 ] || $(CI) logs --tail=50; $(CI) --profile tools down --remove-orphans' EXIT

ci-seguranca:
	docker run --rm -v "$(CURDIR):/repo" $(GITLEAKS) git /repo --redact --no-banner
	# shortcut: p/default são regras vivas do registry, podem avermelhar sem mudança de código.
	docker run --rm -v "$(CURDIR):/src" $(SEMGREP) semgrep scan --config p/default --error --metrics=off

# shortcut: sem arquivo de ambiente na cópia limpa, o phpdotenv gera avisos na suíte (não falham); silenciar se atrapalhar.
ci-api:
	@$(CLEANUP); \
	$(CI) build -q api; \
	for c in "install --no-interaction" "validate --strict" lint analyse audit; do $(CI) run --rm --no-deps api composer $$c; done; \
	$(CI) run --rm api composer test; \
	$(CI) run --rm api $(SEED)

ci-web:
	@$(CLEANUP); \
	for c in ci "run lint" "run typecheck" "audit --audit-level=high" test "run build"; do $(CI) run --rm --no-deps web npm $$c; done

ci-borda: test-caddy test-deploy

## Ordem do deploy (migrations antes do app) contra um docker falso, e casos do porteiro exige-teste
test-deploy:
	docker run --rm -v "$(CURDIR):/w:ro" -w /w redis:7-alpine@sha256:7f7d30b7fdd09467bac58198a1f166dd69789d348d4fe859cccb20e0cf287fbe sh -c 'sh scripts/deploy/test.sh && sh scripts/ci/test.sh'

ci-imagens:
	docker build -f infra/docker/api.Dockerfile -t revenda-ci/api .
	docker build -f infra/docker/caddy.Dockerfile -t revenda-ci/caddy infra/caddy
	$(TRIVY_RUN) revenda-ci/api
	$(TRIVY_RUN) revenda-ci/caddy

## Só o CI em main: publica no GHCR as imagens que o ci-imagens acabou de construir e escanear
publicar: ci-imagens
	@set -e; for i in api caddy; do \
		docker tag revenda-ci/$$i $${REGISTRY:?}/$$i:$${GIT_SHA:?}; docker push $$REGISTRY/$$i:$$GIT_SHA; \
	done

ci-e2e:
	@$(CLEANUP); \
	$(CI) build -q api caddy; \
	$(CI) run --rm --no-deps api composer install --no-interaction; \
	$(CI) run --rm --no-deps web npm ci; \
	$(CI) up -d --wait api vitrine painel caddy; \
	$(CI) exec -T api $(SEED); \
	$(CI) --profile tools run --rm e2e

## Fluxo inteiro, numa cópia limpa do working tree (não toca vendor, node_modules nem banco de dev)
ci:
	@{ git diff --name-only --diff-filter=AMR main; git ls-files -o --exclude-standard; } | sh scripts/ci/exige-teste.sh
	@$(MAKE) --no-print-directory ci-seguranca
	@set -e; dir=$$(mktemp -d); trap 'find "$$dir" -delete' EXIT; \
	git ls-files -co --exclude-standard | tar -cf - -T - | tar -xf - -C "$$dir"; \
	$(MAKE) --no-print-directory -C "$$dir" ci-api ci-web ci-borda ci-imagens ci-e2e
	@$(OK) "CI completo ok"
