#!/bin/sh
# Run only on an isolated hosted PR runner. Do not point this at a shared Docker host.
set -eu
umask 077
test "${GITHUB_ACTIONS:-}" = true
test "${RUNNER_ENVIRONMENT:-}" = github-hosted
test -n "${RUNNER_TEMP:-}"
revision=${1:?expected tested Git SHA}
printf '%s\n' "$revision" | grep -Eq '^[0-9a-f]{40}$'
image="hijauku-hap69-ci:$revision"
source_dir=$(cd "$(dirname "$0")" && pwd)
test_dir=$(mktemp -d "$RUNNER_TEMP/hijauku-hap69.XXXXXX")
export HA_PREFIX="hijauku-hap69-ci-$$" HA_PORT=18079 HA_PUBLIC_URL=disabled
export HA_NETWORK="$HA_PREFIX-dbnet" HA_BACKEND="$HA_PREFIX-backend" HA_VOLUME="$HA_PREFIX-files"
export HA_ROUTER_IMAGE=haproxy:3.2-alpine@sha256:6e68cf7542cc9e23f052ce6bf95af9d3373685fe1f766caa58a6620188f34099
db="$HA_PREFIX-db"
cleanup() {
    result=$?
    docker rm -f "$HA_PREFIX-router" "$HA_PREFIX-blue" "$HA_PREFIX-green" "$db" >/dev/null 2>&1 || true
    docker volume rm "$HA_VOLUME" >/dev/null 2>&1 || true
    docker network rm "$HA_BACKEND" "$HA_NETWORK" >/dev/null 2>&1 || true
    rm -rf -- "$test_dir"
    exit "$result"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
docker network create --internal "$HA_NETWORK" >/dev/null
docker network create --subnet 172.31.253.0/28 "$HA_BACKEND" >/dev/null
docker volume create "$HA_VOLUME" >/dev/null
password=$(openssl rand -hex 20)
docker run --pull never -d --name "$db" --network "$HA_NETWORK" \
    -e POSTGRES_USER=verify -e POSTGRES_PASSWORD="$password" -e POSTGRES_DB=hijauku_hap69_ci postgres:18-alpine >/dev/null
for i in $(seq 1 30); do
    if docker exec "$db" pg_isready -h 127.0.0.1 -U verify -d hijauku_hap69_ci >/dev/null; then break; fi
    sleep 1
done
docker exec "$db" pg_isready -h 127.0.0.1 -U verify -d hijauku_hap69_ci
cd "$test_dir"
cat > runtime.env <<EOF
APP_ENV=testing
APP_DEBUG=false
APP_URL=http://127.0.0.1:$HA_PORT
APP_KEY=base64:$(openssl rand -base64 32)
DB_CONNECTION=pgsql
DB_HOST=$db
DB_PORT=5432
DB_DATABASE=hijauku_hap69_ci
DB_USERNAME=verify
DB_PASSWORD=$password
DB_SSLMODE=disable
DB_URL=
DATABASE_URL=
CACHE_STORE=array
SESSION_DRIVER=database
QUEUE_CONNECTION=sync
MAIL_MAILER=array
SESSION_SECURE_COOKIE=false
HIJAUKU_ACTIVITY_CANCELLATION_ENABLED=true
EOF
unset password
# No APP flag passed: the immutable production image must start safely paused.
docker run --pull never --rm -i --network none -e APP_ENV=production "$image" php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('hijauku.activity_cancellation_enabled') !== false) {
    fwrite(STDERR, "Production must default to paused.\n");
    exit(1);
}
echo "Default production config: activity cancellation is paused.\n";
PHP
docker run --pull never --rm --network "$HA_NETWORK" --env-file runtime.env "$image" php artisan migrate --seed --force --no-interaction
. "$source_dir/ha-runtime.sh"
start_slot blue "$image"
wait_healthy blue
write_route blue
start_router
wait_route blue
route_probe blue "$revision"
docker exec -e HAP69_VERIFY_PHASE=active -i "$(slot_container blue)" php < "$source_dir/verify-hap69-recovery.php"
sed -i 's/^HIJAUKU_ACTIVITY_CANCELLATION_ENABLED=true$/HIJAUKU_ACTIVITY_CANCELLATION_ENABLED=false/' runtime.env
start_slot green "$image"
wait_healthy green
switch_slot green
route_probe green "$revision"
docker exec -e HAP69_VERIFY_PHASE=paused -i "$(slot_container green)" php < "$source_dir/verify-hap69-recovery.php"
echo 'HAP-69 PASS: compatible slots share only a synthetic DB; three HTTP routes and persisted task invariants verified.'
