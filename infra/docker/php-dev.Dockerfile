# Imagem de DEV/CI da API (PHP 8.4 + Composer). A imagem de produção é da Fase 5 (devops).
# Conferido 2026-12-08: docker-library/docs php (docker-php-ext-install, pecl com versão fixa) e composer (COPY --from).
FROM php:8.4-cli@sha256:150f2510d8d74a01a9dffa2fcaf1ec59050b9b8d6cf5c29ffa32b668f4fa0f01
RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql pcntl \
    && pecl install redis-6.3.0 \
    && docker-php-ext-enable redis
COPY --from=composer:2@sha256:faffbcaa22e8687143d4d26d474105f78a9ab13cd2835e3292b52d2768d75e50 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer HOME=/tmp
WORKDIR /app
