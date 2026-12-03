#!/bin/sh
# Destructive tests are confined to dedicated containers, network and volume.
set -eu
umask 077
cd "$(dirname "$0")"
source_dir="$PWD"
test_root=${HA_TEST_ROOT:-$HOME/hijauku}
test_dir=$(mktemp -d "$test_root/.ha-test.XXXXXX")
export HA_PREFIX=hijauku-ha-test-$$
export HA_NETWORK="$HA_PREFIX-dbnet"
export HA_BACKEND="$HA_PREFIX-backend"
export HA_VOLUME="$HA_PREFIX-files"
export HA_PORT=18076
export HA_PUBLIC_URL=disabled
db="$HA_PREFIX-db"
image=${HA_TEST_IMAGE:-$(cat "$HOME/hijauku/current-image")}
prior_image=${HA_TEST_PREVIOUS_IMAGE:-$image}
docker image inspect "$prior_image" >/dev/null
backup=${HA_TEST_BACKUP:-$(find "$HOME/hijauku/backups" -name 'postdeploy-*.dump' -type f | sort | tail -1)}
test -s "$backup"
monitor_pid=
cleanup() {
    result=$?
    if [ "$result" -ne 0 ]; then
        echo 'DIAGNOSTIC: isolated proxy/app state'
        docker logs --tail 25 "$HA_PREFIX-router" 2>&1 || true
        docker ps -a --filter "name=$HA_PREFIX" || true
        if command -v ctl >/dev/null 2>&1; then
            ctl 'show stat' || true
            ctl 'show map /runtime/active.map' || true
        fi
        if [ -f "$test_dir/probes.log" ]; then sort "$test_dir/probes.log" | uniq -c; fi
    fi
    if [ -n "$monitor_pid" ]; then kill "$monitor_pid" 2>/dev/null || true; wait "$monitor_pid" 2>/dev/null || true; fi
    docker rm -f "$HA_PREFIX-router" "$HA_PREFIX-blue" "$HA_PREFIX-green" "$db" >/dev/null 2>&1 || true
    docker volume rm "$HA_VOLUME" >/dev/null 2>&1 || true
    docker network rm "$HA_BACKEND" "$HA_NETWORK" >/dev/null 2>&1 || true
    rm -rf "$test_dir"
    exit "$result"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
docker network create --internal "$HA_NETWORK" >/dev/null
docker network create --subnet "${HA_TEST_BACKEND_SUBNET:-172.31.254.0/28}" "$HA_BACKEND" >/dev/null
docker volume create "$HA_VOLUME" >/dev/null
pw=$(openssl rand -hex 20)
docker run --pull never -d --name "$db" --network "$HA_NETWORK" --cpus .5 --memory 512m \
    -e POSTGRES_USER=verify -e POSTGRES_PASSWORD="$pw" -e POSTGRES_DB=verify postgres:18-alpine >/dev/null
for i in $(seq 1 30); do
    if docker exec "$db" pg_isready -h 127.0.0.1 -U verify -d verify >/dev/null; then break; fi
    sleep 1
done
docker exec "$db" pg_isready -h 127.0.0.1 -U verify -d verify
docker exec "$db" psql -U verify -d verify -v ON_ERROR_STOP=1 -c 'DROP SCHEMA public CASCADE'
docker exec -i "$db" pg_restore -U verify -d verify --exit-on-error --no-owner --no-privileges < "$backup"
sql() { docker exec "$db" psql -U verify -d verify -v ON_ERROR_STOP=1 -Atc "$1"; }
baseline=$(sql 'SELECT count(*) FROM migrations')
users=$(sql 'SELECT count(*) FROM users')
test "$baseline" -ge 9
printf 'RESTORE PASS: %s migrations, %s users in isolated clone\n' "$baseline" "$users"
cd "$test_dir"
cat > runtime.env <<EOF
APP_ENV=testing
APP_DEBUG=false
APP_URL=http://localhost
APP_KEY=base64:$(openssl rand -base64 32)
DB_CONNECTION=pgsql
DB_HOST=$db
DB_PORT=5432
DB_DATABASE=verify
DB_USERNAME=verify
DB_PASSWORD=$pw
DB_SSLMODE=disable
DB_URL=
DATABASE_URL=
CACHE_STORE=array
SESSION_DRIVER=database
QUEUE_CONNECTION=sync
MAIL_MAILER=array
SESSION_SECURE_COOKIE=false
APP_TRUST_PROXY_PROTO=true
EOF
unset pw
mkdir fixtures
cat > fixtures/2099_01_01_000001_create_ha_test.php <<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
return new class extends Migration {
    public function up(): void { Schema::create('ha_test_marker', function (Blueprint $t) { $t->id(); }); }
    public function down(): void { Schema::dropIfExists('ha_test_marker'); }
};
PHP
cat > fixtures/2099_01_01_000002_fail_ha_test.php <<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void { DB::statement('SELECT 1/0'); }
    public function down(): void {}
};
PHP
policy() { python3 -c 'import pathlib,hashlib,json; print(json.dumps({p.stem:hashlib.sha256(p.read_bytes()).hexdigest() for p in pathlib.Path("fixtures").glob("*.php")}))' > policy.json; }
migrate() {
    docker run --pull never --rm --network "$HA_NETWORK" --env-file runtime.env --cpus .5 --memory 512m \
        --mount "type=bind,src=$source_dir/atomic-migrate.php,dst=/tmp/atomic-migrate.php,readonly" \
        --mount "type=bind,src=$PWD/fixtures,dst=/var/www/html/database/migrations,readonly" \
        --mount "type=bind,src=$PWD/policy.json,dst=/var/www/html/deploy/migration-policy.json,readonly" \
        "$image" php /tmp/atomic-migrate.php
}
echo '{}' > policy.json
if migrate; then echo 'Unreviewed migration incorrectly accepted' >&2; exit 1; fi
test "$(sql 'SELECT count(*) FROM migrations')" = "$baseline"
echo 'UNREVIEWED MIGRATION REJECTED'
policy
if migrate > failing-migration.log 2>&1; then echo 'Failing migration incorrectly committed' >&2; exit 1; fi
cat failing-migration.log
grep -q '22012' failing-migration.log
test "$(sql "SELECT to_regclass('public.ha_test_marker') IS NULL")" = t
test "$(sql 'SELECT count(*) FROM migrations')" = "$baseline"
test "$(sql 'SELECT count(*) FROM users')" = "$users"
echo 'ATOMIC ROLLBACK PASS: both DDL and migration ledger restored'
rm fixtures/2099_01_01_000002_fail_ha_test.php
policy
migrate
test "$(sql "SELECT to_regclass('public.ha_test_marker') IS NOT NULL")" = t
test "$(sql 'SELECT count(*) FROM migrations')" -eq "$((baseline + 1))"
echo 'REVIEWED ADDITIVE MIGRATION PASS'

. "$source_dir/ha-runtime.sh"
start_slot blue "$prior_image"
wait_healthy blue
write_route blue
start_router
wait_route blue
limit_full blue
record_image current-image "$prior_image"
# Monitor real HTTP on isolated proxy while rolling forward and back.
(
    while :; do
        c=$(curl -sS --max-time 4 -o /dev/null -w '%{http_code}' "http://127.0.0.1:$HA_PORT/up" || true)
        printf '%s\n' "$c" >> "$test_dir/probes.log"
        sleep .25
    done
) &
monitor_pid=$!
rollout "$image" test-success
test "$(active_slot)" = green
test "$(slot_image green)" = "$image"
route_probe green
echo 'BLUE-GREEN SWITCH PASS'
# Fault injection ONLY in this isolated network; health is real, post-switch gate fails.
public_probe() { echo 'TEST: reject the candidate after traffic switch' >&2; return 1; }
if rollout "$prior_image" test-postswitch-failure; then echo 'Failed verification incorrectly accepted' >&2; exit 1; fi
test "$(active_slot)" = green
test "$(slot_image green)" = "$image"
route_probe green
test "$(cat failed-image)" = test-postswitch-failure
test "$(cat current-image)" = "$image"
echo 'POST-SWITCH ROLLBACK PASS'
# Negative candidate cannot be found locally; docker --pull never prevents any fetch.
if rollout "$HA_PREFIX-missing:never" test-start-failure; then echo 'Failed startup incorrectly accepted' >&2; exit 1; fi
test "$(active_slot)" = green
test "$(slot_image green)" = "$image"
route_probe green
test "$(cat failed-image)" = test-start-failure
echo 'CANDIDATE START FAILURE PASS'
kill "$monitor_pid" 2>/dev/null || true
wait "$monitor_pid" 2>/dev/null || true
monitor_pid=
total=$(wc -l < probes.log)
test "$total" -gt 5
bad=$(grep -vc '^200$' probes.log || true)
printf 'CONTINUOUS PROBES: %s total, %s errors\n' "$total" "$bad"
test "$bad" = 0
echo 'ALL ISOLATED HA TESTS PASS'
