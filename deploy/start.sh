#!/bin/sh
set -eu

test -n "${APP_KEY:-}"
php artisan optimize --no-interaction
chown -R www-data:www-data bootstrap/cache storage/framework

exec apache2-foreground
