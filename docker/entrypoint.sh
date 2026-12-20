#!/bin/sh
set -e

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

if [ "${RUN_BASE_SEEDERS:-true}" = "true" ]; then
    php artisan db:seed --class=CadStandardSeeder --force
    php artisan db:seed --class=TemplateChecklistSeeder --force
fi

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
