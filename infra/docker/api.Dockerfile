# syntax=docker/dockerfile:1
# Imagem de PRODUÇÃO da API (staging e prod). Dev/CI de teste usa php-dev.Dockerfile.
# Build (contexto = raiz do repo): docker build -f infra/docker/api.Dockerfile -t api:<sha> .
# Mesma imagem para http (padrão), reverb, queue e scheduler: só troca o command no stack.yml.
# Conferido 2026-12-08: frankenphp.dev/docs/{docker,laravel,production} (tags, install-php-extensions,
# não-root com setcap -r + SERVER_NAME em porta alta, php.ini-production) e Caddyfile padrão da imagem.
# Alpine (não Debian): Trivy 2026-12-08 deu 391 HIGH/CRITICAL no bookworm (~200 sem correção) contra 19 no alpine,
# todos corrigíveis com apk upgrade. A doc do FrankenPHP prefere Debian por desempenho (musl); o k6 mede.

FROM dunglas/frankenphp:1-php8.4-alpine@sha256:ea2f9583764127c80e7d1889cacc8ac88a7b112fd237d71cb1270ede51b285c4 AS base
# apk upgrade: pacotes do SO com correção de segurança publicada depois do build da imagem base
RUN apk upgrade --no-cache \
    && install-php-extensions pdo_mysql pcntl redis-6.3.0 \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    # código é imutável na imagem: opcache não precisa olhar o disco
    && printf 'opcache.enable_cli=1\nopcache.validate_timestamps=0\nopcache.memory_consumption=192\n' > "$PHP_INI_DIR/conf.d/zz-opcache.ini"

FROM base AS build
COPY --from=composer:2@sha256:faffbcaa22e8687143d4d26d474105f78a9ab13cd2835e3292b52d2768d75e50 /usr/bin/composer /usr/bin/composer
RUN install-php-extensions zip
WORKDIR /app
COPY apps/api/composer.json apps/api/composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY apps/api/ ./
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction

FROM base
# :8080 sem TLS: o TLS fica no Caddy de borda (stack.yml). Porta alta = não precisa de capability.
ENV SERVER_NAME=:8080 APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
RUN addgroup -S -g 10001 app && adduser -S -D -H -u 10001 -G app app \
    && setcap -r /usr/local/bin/frankenphp \
    && chown -R app:app /config/caddy /data/caddy
WORKDIR /app
# código root-owned (só leitura para o app); só storage e bootstrap/cache graváveis
COPY --from=build /app /app
RUN chown -R app:app storage bootstrap/cache
COPY --chmod=755 infra/docker/api-entrypoint.sh /usr/local/bin/api-entrypoint
USER app
EXPOSE 8080
HEALTHCHECK --interval=10s --timeout=3s --start-period=20s --retries=3 \
    CMD curl -fsS -o /dev/null http://127.0.0.1:8080/health || exit 1
ENTRYPOINT ["api-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
