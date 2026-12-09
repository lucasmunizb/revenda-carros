# syntax=docker/dockerfile:1
# Imagem de PRODUÇÃO da API (staging e prod): php-fpm em :9000, atrás do Caddy de borda (FastCGI).
# Dev/CI de teste usa php-dev.Dockerfile.
# Build (contexto = raiz do repo): docker build -f infra/docker/api.Dockerfile -t api:<sha> .
# Mesma imagem para fpm (padrão), queue e scheduler: só troca o command no stack.yml
# (nesses, sobrescrever o healthcheck: não há fpm escutando).
# Conferido 2026-12-08: docker-library/docs php (docker-php-ext-install, pecl com versão fixa,
# php.ini-production) e pool padrão da imagem (listen 9000, clear_env = no, logs em stderr).
# Por que não FrankenPHP: traz Caddy/Go dentro da API (go-jose v3 com CVE HIGH sem correção);
# php-fpm-alpine deu 0 HIGH/CRITICAL no Trivy em 2026-12-08.

FROM php:8.4-fpm-alpine@sha256:ac0640d15ef5955c61ad141e84707fc1a806770a42547407f56e6257eebe817e AS base
# apk upgrade: correções de segurança publicadas depois do build da imagem base.
# fcgi: cgi-fcgi do healthcheck (curl não fala FastCGI).
RUN apk upgrade --no-cache \
    && apk add --no-cache fcgi \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql pcntl \
    && pecl install redis-6.3.0 \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    # código é imutável na imagem: opcache não precisa olhar o disco
    && printf 'opcache.enable_cli=1\nopcache.validate_timestamps=0\nopcache.memory_consumption=192\n' > "$PHP_INI_DIR/conf.d/zz-opcache.ini"

FROM base AS build
COPY --from=composer:2@sha256:faffbcaa22e8687143d4d26d474105f78a9ab13cd2835e3292b52d2768d75e50 /usr/bin/composer /usr/bin/composer
RUN apk add --no-cache unzip
WORKDIR /app
COPY apps/api/composer.json apps/api/composer.lock ./
# 3 tentativas: o dist vem do api.github.com, que devolve 504 esporádico (visto no CI em 2026-12-09)
RUN for i in 1 2 3; do \
      composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader && exit 0; \
      sleep 5; \
    done; exit 1
COPY apps/api/ ./
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction

FROM base
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
WORKDIR /app
# código root-owned (só leitura para o app); só storage e bootstrap/cache graváveis
COPY --from=build /app /app
RUN chown -R www-data:www-data storage bootstrap/cache
COPY --chmod=755 infra/docker/api-entrypoint.sh /usr/local/bin/api-entrypoint
COPY --chmod=755 infra/docker/api-healthcheck.sh /usr/local/bin/api-healthcheck
# fpm inteiro (master + workers) como www-data: porta 9000 não precisa de root
USER www-data
EXPOSE 9000
HEALTHCHECK --interval=10s --timeout=3s --start-period=20s --retries=3 CMD ["api-healthcheck"]
ENTRYPOINT ["api-entrypoint"]
CMD ["php-fpm"]
