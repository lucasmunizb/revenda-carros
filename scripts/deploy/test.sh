#!/bin/sh
# Roda o remote.sh com um `docker` falso e confere a ordem: migrations antes de trocar o app.
set -u
cd "$(dirname "$0")"
tmp=$(mktemp -d)
trap 'find "$tmp" -delete' EXIT

cat > "$tmp/docker" <<'FAKE'
#!/bin/sh
echo "$*" >> "$LOG"
case "$*" in
  "service inspect rv_manutencao") exit "${FIRST:-0}" ;;
  "service inspect --format"*) echo "${UPDATE_STATE:-completed}" ;;
  "ps -q"*) echo cid ;;
  *"${FAIL_ON:-nada}"*) exit 1 ;;
esac
FAKE
chmod +x "$tmp/docker"

fails=0
# run <esperado: 0|1> <nome> [VAR=valor...]
run() {
  want=$1 name=$2; shift 2
  LOG="$tmp/log"; : > "$LOG"
  env "$@" PATH="$tmp:$PATH" LOG="$LOG" STACK=rv REGISTRY=reg GIT_SHA=abc PAINEL_HOST=p APP_BASE_DOMAIN=d \
    sh ./remote.sh > "$tmp/out" 2>&1
  got=$?
  [ "$got" -ne 0 ] && got=1
  check "$name: exit $want" test "$got" = "$want"
}
check() { d=$1; shift; "$@" || { echo "FALHOU: $d"; cat "$tmp/log" "$tmp/out"; fails=1; }; }
line() { grep -n -- "$1" "$tmp/log" | head -1 | cut -d: -f1; }
has() { grep -q -- "$1" "$tmp/log"; }
hasnt() { ! has "$1"; }
before() { a=$(line "$1"); b=$(line "$2"); [ -n "$a" ] && [ -n "$b" ] && [ "$a" -lt "$b" ]; }

run 0 "deploy normal"
check "central antes das matrizes" before "artisan migrate " "tenants:migrar"
check "matrizes antes de trocar o app" before "tenants:migrar" "stack deploy"
check "manutenção volta a 0" before "tenants:migrar" "replicas 0"
check "usa a imagem nova na manutenção" has "image reg/api:abc"

run 1 "matriz falhou" FAIL_ON=tenants:migrar
check "app não é trocado" hasnt "stack deploy"
check "manutenção volta a 0 mesmo na falha" has "replicas 0"

run 1 "central falhou" "FAIL_ON=artisan migrate "
check "não migra matrizes" hasnt "tenants:migrar"
check "app não é trocado" hasnt "stack deploy"

run 0 "primeiro deploy" FIRST=1
check "cria a stack antes de migrar" before "stack deploy" "artisan migrate "

run 1 "swarm fez rollback" UPDATE_STATE=rollback_completed

run 1 "imagem não publicada" "FAIL_ON=manifest inspect"
check "não toca em serviço" hasnt "service update"
check "não sobe a stack" hasnt "stack deploy"

[ "$fails" = 0 ] && echo "deploy: ok"
exit "$fails"
