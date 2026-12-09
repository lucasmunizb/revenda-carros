#!/bin/sh
# Cache de config/rotas/views no START, nunca no build: os segredos (X_FILE) só existem no container.
set -e
php artisan config:cache
php artisan route:cache
php artisan view:cache
exec docker-php-entrypoint "$@"
