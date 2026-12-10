#!/bin/sh
# Cache de config/rotas no START, nunca no build: os segredos (X_FILE) só existem no container.
set -e
php artisan config:cache
php artisan route:cache
exec docker-php-entrypoint "$@"
