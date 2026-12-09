#!/bin/sh
# HEALTHCHECK do php-fpm: chama GET /health do Laravel via FastCGI (curl não fala FastCGI).
# Saudável só com {"status":"ok"} (banco e Redis respondendo), não só com o processo vivo.
out=$(SCRIPT_FILENAME=/app/public/index.php SCRIPT_NAME=/index.php \
    REQUEST_METHOD=GET REQUEST_URI=/health QUERY_STRING= SERVER_NAME=localhost \
    cgi-fcgi -bind -connect 127.0.0.1:9000 2>/dev/null) || exit 1
case "$out" in
    *'"status":"ok"'*) exit 0 ;;
esac
exit 1
