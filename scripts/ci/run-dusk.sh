#!/usr/bin/env bash
set -euo pipefail

: "${APP_URL:?Set APP_URL to the Dusk server URL.}"
: "${DUSK_ARTIFACT_DIR:?Set DUSK_ARTIFACT_DIR to a diagnostics directory.}"
mkdir -p "$DUSK_ARTIFACT_DIR"

if [[ "${APP_ENV:-}" != testing || "${DB_CONNECTION:-}" != sqlite || ! "${DB_DATABASE:-}" -ef database/dusk.sqlite ]]; then
    echo 'Dusk requires testing mode and the isolated database/dusk.sqlite file.' >&2
    exit 2
fi

if [[ ! "$APP_URL" =~ ^http://127\.0\.0\.1:([0-9]+)$ ]]; then
    echo 'APP_URL must be an HTTP loopback URL with a port.' >&2
    exit 2
fi

server_port="${BASH_REMATCH[1]}"
export DB_URL='' DATABASE_URL=''

server_pid=
test_pid=
server_status="$DUSK_ARTIFACT_DIR/server-status.txt"
server_log="$DUSK_ARTIFACT_DIR/server.log"

cleanup() {
    local status=$?

    if (( status != 0 )); then
        {
            printf 'Dusk exit status: %s\n' "$status"
            printf 'PHP server PID: %s\n' "${server_pid:-not-started}"
            if [[ -n "$server_pid" ]]; then
                ps -p "$server_pid" -o pid,ppid,stat,etime,comm || true
            fi
            if command -v ss >/dev/null; then
                ss -ltnp "( sport = :$server_port )" || true
            fi
            curl --silent --show-error --output /dev/null --max-time 3 \
                --write-out 'GET /up: HTTP %{http_code}\n' "$APP_URL/up" || true
        } > "$server_status" 2>&1
        cat "$server_status"
        if [[ -f "$server_log" ]]; then
            tail -n 100 "$server_log"
        fi
    fi

    if [[ -n "$test_pid" ]]; then
        kill "$test_pid" 2>/dev/null || true
        wait "$test_pid" 2>/dev/null || true
    fi
    if [[ -n "$server_pid" ]]; then
        kill "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

# Laravel's router resolves the public path from the working directory.
(
    cd public
    exec php -d max_execution_time=120 -S "127.0.0.1:$server_port" \
        ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
) </dev/null >"$server_log" 2>&1 &
server_pid=$!

ready=false
for ((attempt = 1; attempt <= 30; attempt++)); do
    if ! kill -0 "$server_pid" 2>/dev/null; then
        echo 'Dusk server exited before it became ready.' >&2
        exit 1
    fi
    if curl --fail --silent --max-time 2 --output /dev/null "$APP_URL/up"; then
        ready=true
        break
    fi
    sleep 1
done

if [[ "$ready" != true ]]; then
    echo 'Dusk server did not pass /up readiness.' >&2
    exit 1
fi

php vendor/bin/phpunit -c phpunit.dusk.xml --testsuite=Browser &
test_pid=$!
while kill -0 "$test_pid" 2>/dev/null; do
    if ! kill -0 "$server_pid" 2>/dev/null; then
        echo 'Dusk server exited while browser tests were running.' >&2
        exit 1
    fi
    sleep 1
done

status=0
wait "$test_pid" || status=$?
test_pid=
if ! kill -0 "$server_pid" 2>/dev/null; then
    echo 'Dusk server exited while browser tests were running.' >&2
    exit 1
fi

exit "$status"
