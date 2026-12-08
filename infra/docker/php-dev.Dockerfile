# Imagem de DEV/CI da API (PHP 8.4 + Composer). A imagem de produção é da Fase 5 (devops).
# Conferido 2026-12-08: docker-library/docs php (docker-php-ext-install, pecl com versão fixa) e composer (COPY --from).
FROM php:8.4-cli
RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql pcntl \
    && pecl install redis-6.3.0 \
    && docker-php-ext-enable redis
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer HOME=/tmp
WORKDIR /app
