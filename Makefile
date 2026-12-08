# Tudo roda em container; nada é instalado no host.
.PHONY: up down migrate

TENANT_DB ?= tenant_padrao
ARTISAN   := docker compose run --rm api php artisan
MYSQL     := docker compose exec -T -e MYSQL_PWD=root mysql mysql -uroot

## Sobe todos os serviços e roda as migrations
up:
	docker compose up -d --wait --remove-orphans
	$(MAKE) migrate

## Derruba todos os serviços (inclusive os do profile tools)
down:
	docker compose --profile tools down --remove-orphans

## Migrations: central (database/migrations) e tenant padrão (database/migrations/tenant)
# shortcut: tenant padrão = schema fixo com o usuário app; na Tarefa 4 vira `tenant:create` + `tenants:migrate` (stancl) com usuário MySQL próprio.
migrate:
	$(ARTISAN) migrate --force
	$(MYSQL) -e "CREATE DATABASE IF NOT EXISTS \`$(TENANT_DB)\`; GRANT ALL PRIVILEGES ON \`$(TENANT_DB)\`.* TO 'app'@'%';"
	docker compose run --rm -e DB_DATABASE=$(TENANT_DB) api php artisan migrate --force --path=database/migrations/tenant
