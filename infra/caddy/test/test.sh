#!/bin/sh
# Regras da borda. $1 = host, $2 = caminho, $3 = status, $4 = trecho esperado no corpo.
fail=0
check() {
	out=$(curl -s --path-as-is -m 5 -w ' %{http_code}' -H "Host: $1" \
		-H 'X-Tenant-Host: forjado' -H 'X_Tenant_Host: forjado' -H 'X-Tenant_Host: forjado' -H 'X_Tenant-Host: forjado' \
		-H 'X-Ssr-Token: forjado' "http://caddy$2")
	case "$out" in
		*"$4"*" $3") echo "ok   $1$2" ;;
		*) echo "FAIL $1$2 — esperava $3 '$4', veio: $out"; fail=1 ;;
	esac
}
curl -s -o /dev/null --retry 20 --retry-delay 1 --retry-all-errors http://caddy/health

# domínio do painel
check painel.test /estoque              200 'painel uri=/estoque tenant=[]'
check painel.test /api/v1/auth/login    200 'api uri=/api/v1/auth/login tenant=[]'
check painel.test /sanctum/csrf-cookie  200 'api uri=/sanctum/csrf-cookie'
check painel.test /broadcasting/auth    200 'api uri=/broadcasting/auth'
check painel.test /app/chave            200 'reverb uri=/app/chave tenant=[]'
check painel.test /internal/tls-ask     404 ''

# domínio de matriz: só vitrine, API pública, health e websocket
check loja.test /                        200 'vitrine uri=/ tenant=[]'
check loja.test /api/v1/vitrine/site?a=1 200 'api uri=/api/v1/vitrine/site?a=1 tenant=[]'
check loja.test /app/chave               200 'reverb uri=/app/chave'
check loja.test /health                  200 'api uri=/health'
check loja.test /api/v1/auth/login       404 ''
check loja.test /api/v1/vehicles         404 ''
check loja.test /API/v1/vehicles         404 ''
check loja.test /api/v1/vitrine/../auth/login     404 ''
check loja.test /api/v1/vitrine/%2e%2e/auth/login 404 ''
check loja.test /sanctum/csrf-cookie     404 ''
check loja.test /broadcasting/auth       404 ''
check loja.test /internal/tls-ask        404 ''

# porta interna (SSR): não é publicada, mantém X-Tenant-Host. /internal só para o próprio Caddy (ver Makefile).
check_internal() {
	out=$(curl -s -m 5 -w ' %{http_code}' -H 'X-Tenant-Host: loja.test' "http://caddy:8081$1")
	case "$out" in
		*"$3"*" $2") echo "ok   :8081$1" ;;
		*) echo "FAIL :8081$1 — esperava $2 '$3', veio: $out"; fail=1 ;;
	esac
}
check_internal /api/v1/vitrine/site 200 'tenant=[loja.test]'
check_internal /internal/tls-ask    404 ''
check_internal /api/v1/vehicles     404 ''

# o segredo do SSR não entra de fora
curl -s -m 5 -H 'Host: loja.test' -H 'X-Ssr-Token: forjado' -H 'X_Ssr_Token: forjado' -H 'X-Ssr_Token: forjado' http://caddy/api/v1/vitrine/site | grep -q 'ssr=\[\]' \
	|| { echo 'FAIL X-Ssr-Token de fora chegou na API'; fail=1; }

# cabeçalhos de segurança, também sobre resposta do upstream
for url in /estoque /api/v1/me; do
	h=$(curl -s -D - -o /dev/null -H 'Host: painel.test' "http://caddy$url" | tr -d '\r')
	for want in 'Strict-Transport-Security: max-age=31536000' 'X-Content-Type-Options: nosniff' \
		'X-Frame-Options: DENY' 'Referrer-Policy: strict-origin-when-cross-origin' \
		'Permissions-Policy: ' 'Content-Security-Policy: frame-ancestors'; do
		echo "$h" | grep -qi "^$want" || { echo "FAIL $url sem '$want'"; fail=1; }
	done
	echo "$h" | grep -qiE '^(server|x-powered-by):' && { echo "FAIL $url expõe Server/X-Powered-By"; fail=1; }
done

[ $fail = 0 ] && echo 'borda: tudo ok'
exit $fail
