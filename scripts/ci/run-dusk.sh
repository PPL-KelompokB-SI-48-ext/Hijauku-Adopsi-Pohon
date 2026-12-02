#!/usr/bin/env bash
set -euo pipefail
: "${APP_URL:?Set APP_URL to the Dusk server URL.}"
: "${DUSK_ARTIFACT_DIR:?Set DUSK_ARTIFACT_DIR.}"
if [[ "${APP_ENV:-}" != testing || "${DB_CONNECTION:-}" != sqlite || ! "${DB_DATABASE:-}" -ef database/dusk.sqlite ]]; then
    echo 'Dusk requires the isolated testing database.' >&2; exit 2
fi
if [[ ! "$APP_URL" =~ ^http://127\.0\.0\.1:([0-9]+)$ ]]; then
    echo 'APP_URL must use loopback and a port.' >&2; exit 2
fi
port="${BASH_REMATCH[1]}"
export DB_URL='' DATABASE_URL=''
mkdir -p "$DUSK_ARTIFACT_DIR"
dir="$(cd "$DUSK_ARTIFACT_DIR" && pwd)"
root="$(pwd)"
fpm_pid= nginx_pid= test_pid=
cleanup() {
    local status=$?
    if (( status != 0 )); then
        {
            echo "Dusk exit status: $status"
            ps -p "${fpm_pid:-0},${nginx_pid:-0}" -o pid,ppid,stat,etime,comm || true
            ss -ltnp "( sport = :$port )" || true
            curl -sS -o /dev/null --max-time 3 -w 'GET /up: HTTP %{http_code}\n' "$APP_URL/up" || true
        } > "$dir/server-status.txt" 2>&1
        cat "$dir/server-status.txt"
        for log in "$dir"/{fpm,nginx-error,nginx-access}.log; do
            [[ ! -f "$log" ]] || tail -n 80 "$log"
        done
    fi
    for pid in "$test_pid" "$nginx_pid" "$fpm_pid"; do
        if [[ -n "$pid" ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi
    done
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
cat > "$dir/fpm.conf" <<EOF
[global]
error_log = $dir/fpm.log
daemonize = no
[www]
user = $(id -un)
group = $(id -gn)
listen = $dir/fpm.sock
listen.mode = 0600
pm = static
pm.max_children = 1
clear_env = no
catch_workers_output = yes
php_admin_value[opcache.enable] = 0
php_admin_value[max_execution_time] = 120
EOF
cat > "$dir/nginx.conf" <<EOF
daemon off;
pid $dir/nginx.pid;
error_log $dir/nginx-error.log;
events { worker_connections 128; }
http {
    include /etc/nginx/mime.types;
    access_log $dir/nginx-access.log;
    client_body_temp_path $dir/client-body;
    proxy_temp_path $dir/proxy;
    fastcgi_temp_path $dir/fastcgi;
    uwsgi_temp_path $dir/uwsgi;
    scgi_temp_path $dir/scgi;
    server {
        listen 127.0.0.1:$port;
        server_name localhost;
        root "$root/public";
        index index.php;
        location / { try_files \$uri \$uri/ /index.php?\$query_string; }
        location = /index.php {
            include /etc/nginx/fastcgi_params;
            fastcgi_param SCRIPT_FILENAME \$document_root/index.php;
            fastcgi_pass unix:$dir/fpm.sock;
            fastcgi_read_timeout 120s;
        }
        location ~ \.php$ { return 404; }
        location ~ /\. { deny all; }
    }
}
EOF
php-fpm8.4 -F -y "$dir/fpm.conf" >"$dir/fpm-stdout.log" 2>&1 &
fpm_pid=$!
nginx -p "$dir/" -c "$dir/nginx.conf" >"$dir/nginx-stdout.log" 2>&1 &
nginx_pid=$!
healthy_processes() {
    kill -0 "$fpm_pid" "$nginx_pid" 2>/dev/null &&
        ! grep -Eq 'exited on signal|segfault|child .* exited with code [1-9]' "$dir/fpm.log" 2>/dev/null
}
ready=false
for ((attempt=1; attempt<=30; attempt++)); do
    if ! healthy_processes; then echo 'Dusk server process failed.' >&2; exit 1; fi
    if curl -fsS --max-time 2 -o /dev/null "$APP_URL/up"; then ready=true; break; fi
    sleep 1
done
[[ "$ready" == true ]] || { echo 'Dusk server did not pass readiness.' >&2; exit 1; }
php vendor/bin/phpunit -c phpunit.dusk.xml --testsuite=Browser &
test_pid=$!
while kill -0 "$test_pid" 2>/dev/null; do
    if ! healthy_processes; then echo 'Dusk server or PHP worker failed.' >&2; exit 1; fi
    sleep 1
done
status=0
wait "$test_pid" || status=$?
test_pid=
if ! healthy_processes || ! curl -fsS --max-time 5 -o /dev/null "$APP_URL/up"; then exit 1; fi
exit "$status"
