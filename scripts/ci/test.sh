#!/bin/sh
# Casos do porteiro exige-teste.sh. Rodar da raiz: sh scripts/ci/test.sh
fail=0
caso() { # esperado(0 passa | 1 barra) arquivos...
  want=$1; shift
  printf '%s\n' "$@" | sh scripts/ci/exige-teste.sh >/dev/null; got=$?
  [ "$got" = "$want" ] || { echo "FALHOU: '$*' esperado $want, veio $got"; fail=1; }
}
caso 1 apps/api/app/Models/User.php
caso 1 apps/api/bootstrap/app.php
caso 1 apps/api/config/session.php
caso 1 apps/api/database/migrations/x.php
caso 1 apps/api/app/Models/User.php apps/api/tests/Feature/vazio.txt
caso 0 apps/api/app/Models/User.php apps/api/tests/Feature/UserTest.php
caso 0 apps/api/resources/legal/privacidade.md
caso 1 apps/web/projects/painel/src/app/app.ts
caso 1 apps/web/projects/painel/src/app/app.html
caso 0 apps/web/projects/painel/src/app/app.html apps/web/projects/painel/src/app/app.spec.ts
caso 0 apps/web/projects/painel/src/app/app.ts apps/web/e2e/smoke.spec.ts
caso 0 docs/SCALE.md
[ "$fail" = 0 ] && echo "exige-teste ok"
exit $fail
