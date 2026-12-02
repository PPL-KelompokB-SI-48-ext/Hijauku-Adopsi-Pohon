#!/bin/sh
set -eu

if [ "$(docker inspect --format '{{.State.Health.Status}}' hijauku-web 2>/dev/null || true)" = healthy ]; then
    docker exec --user www-data hijauku-web php artisan schedule:run --no-interaction
fi
