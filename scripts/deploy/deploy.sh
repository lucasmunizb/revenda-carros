#!/bin/sh
# Deploy manual, da máquina do dono. Uso:
#   DEPLOY_SSH=user@ip PAINEL_HOST=painel.dominio APP_BASE_DOMAIN=dominio sh scripts/deploy/deploy.sh <sha>
# Voltar versão: rodar de novo com o sha anterior (migrations são expand/contract).
# STACK=staging|prod (padrão: staging). Os arquivos vão do próprio sha, nunca da árvore de trabalho.
set -eu
sha=${1:?uso: deploy.sh <sha de um commit da main>}
: "${DEPLOY_SSH:?}" "${PAINEL_HOST:?}" "${APP_BASE_DOMAIN:?}"
STACK=${STACK:-staging}
REGISTRY=ghcr.io/lucasmunizb/revenda-carros

# valores vão para um shell remoto
for v in "$STACK" "$PAINEL_HOST" "$APP_BASE_DOMAIN"; do
  case $v in *[!A-Za-z0-9.-]*|'') echo "valor inválido: $v"; exit 1 ;; esac
done

git fetch -q origin main
sha=$(git rev-parse --verify "$sha^{commit}")
git merge-base --is-ancestor "$sha" origin/main || { echo "$sha não está na origin/main"; exit 1; }

dir="deploy-$STACK"
git archive "$sha" stack.yml infra/mysql/prod-users.sh scripts/deploy/remote.sh \
  | ssh "$DEPLOY_SSH" "mkdir -p $dir && tar -x -C $dir"
ssh "$DEPLOY_SSH" "STACK=$STACK REGISTRY=$REGISTRY GIT_SHA=$sha PAINEL_HOST=$PAINEL_HOST APP_BASE_DOMAIN=$APP_BASE_DOMAIN sh $dir/scripts/deploy/remote.sh"
echo "no ar ($STACK): $sha"
