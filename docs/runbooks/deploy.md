# Deploy (manual, por SSH)

Ainda não executado em servidor real. Hoje só há imagens de `api` e `caddy`.

## Uma vez, no servidor
1. Docker instalado; `docker swarm init`. O usuário do SSH precisa rodar `docker` sem sudo.
2. `docker login ghcr.io -u lucasmunizb` com um token que só tenha `read:packages`.
3. Criar os secrets (valor pela entrada padrão, nunca em argumento): `docker secret create <nome> -`
   para `app_key`, `db_password`, `db_migrator_password`, `mysql_root_password`, `ssr_token`
   (`ssr_token` = texto aleatório longo, ex.: `openssl rand -hex 32`).
   Senhas do banco só com letras e números. Guardar cópia recuperável, `app_key` também em papel:
   sem ela as senhas das matrizes ficam ilegíveis.

## Cada deploy
Esperar o CI da `main` terminar (job "publica imagens no GHCR"), então, na sua máquina:

    DEPLOY_SSH=user@ip PAINEL_HOST=painel.dominio APP_BASE_DOMAIN=dominio sh scripts/deploy/deploy.sh <sha>

`STACK=prod` para produção (padrão: `staging`). Migrations rodam antes; se alguma matriz falhar,
o app não é trocado. Repetir só as falhas: `php artisan tenants:migrar --so-falhas` no `manutencao`.

Staging e prod no mesmo servidor ainda não funciona: os dois publicam a porta 80.

## Voltar versão
Mesmo comando com o sha anterior. Se o Swarm já desfez a troca sozinho, o script ainda pode acusar
falha (`rollback_completed`) com a versão certa no ar: conferir com `docker service ps <stack>_api`.

## Se mudar `infra/mysql/prod-users.sh`
Config do Swarm é imutável: trocar o nome `mysql_users` no `stack.yml` (ex.: `mysql_users_v2`),
senão o `stack deploy` falha. O script só roda em volume novo do MySQL.

## Depois
`curl -fsS http://<servidor>/health -H 'Host: <PAINEL_HOST>'` → `"status":"ok"`.
