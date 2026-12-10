#!/bin/sh
# Roda NO SERVIDOR (manager do Swarm), chamado pelo deploy.sh. Ordem: migrations, depois o app.
# Env: STACK REGISTRY GIT_SHA PAINEL_HOST APP_BASE_DOMAIN
set -eu
cd "$(dirname "$0")/../.."
: "${STACK:?}" "${REGISTRY:?}" "${GIT_SHA:?}" "${PAINEL_HOST:?}" "${APP_BASE_DOMAIN:?}"
export REGISTRY GIT_SHA PAINEL_HOST APP_BASE_DOMAIN
svc="${STACK}_manutencao"

# Sem imagem (CI vermelho ou ainda rodando) o Swarm fica re-tentando; o CI só publica com tudo verde.
for i in api caddy; do docker manifest inspect "$REGISTRY/$i:$GIT_SHA" >/dev/null; done

stack_up() { docker stack deploy -c stack.yml --with-registry-auth --detach=false "$STACK"; }

migrate() {
  trap 'docker service update --detach=false --replicas 0 "$svc"' EXIT
  # shortcut: só a imagem é trocada antes das migrations; env/secret novo da manutenção no stack.yml
  # só vale depois do stack deploy. Se uma release precisar disso, subir o stack.yml em duas etapas.
  docker service update --detach=false --with-registry-auth --image "$REGISTRY/api:$GIT_SHA" --replicas 1 "$svc"
  cid=$(docker ps -q -f "label=com.docker.swarm.service.name=$svc")
  docker exec "$cid" php artisan migrate --database=migrator --force
  docker exec "$cid" php artisan tenants:migrar
  trap - EXIT
  docker service update --detach=false --replicas 0 "$svc"
}

if docker service inspect "$svc" >/dev/null 2>&1; then
  migrate
  stack_up
else
  stack_up   # primeiro deploy: não há serviço nem banco para migrar antes
  migrate
fi

# O stack deploy sai com 0 mesmo quando o Swarm desfaz a troca.
state=$(docker service inspect --format '{{if .UpdateStatus}}{{.UpdateStatus.State}}{{else}}completed{{end}}' "${STACK}_api")
[ "$state" = completed ] || { echo "api: troca não concluída ($state); versão anterior no ar"; exit 1; }
