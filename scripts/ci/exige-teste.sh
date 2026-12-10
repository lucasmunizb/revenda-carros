#!/bin/sh
# Lê os arquivos do diff (um por linha) e falha se há código de app sem nenhum teste.
# shortcut: heurística por arquivo, não por comportamento; refinar se der falso positivo.
# shortcut: CSS/SCSS e resources/ ficam de fora (estilo e texto não pedem teste); *Test.php vazio ainda passa.
files=$(cat)
has() { printf '%s\n' "$files" | grep -Eq "$1"; }
fail=0
if has '^apps/api/(app|routes|bootstrap|config|database)/.*\.php$' && ! has '^apps/api/tests/.*Test\.php$'; then
  echo "API: código mudou sem *Test.php em apps/api/tests/"; fail=1
fi
if printf '%s\n' "$files" | grep -E '^apps/web/projects/[^/]+/src/.*\.(ts|html)$' | grep -qv '\.spec\.ts$' \
  && ! has '^apps/web/(e2e/|projects/.*\.spec\.ts$)'; then
  echo "Web: código mudou sem *.spec.ts nem e2e/"; fail=1
fi
exit $fail
