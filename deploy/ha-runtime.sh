#!/bin/sh
# Source while holding release.lock. Each slot gets half the app budget during overlap.
HA_PREFIX=${HA_PREFIX:-hijauku}
HA_NETWORK=${HA_NETWORK:-genfity-edge}
HA_BACKEND=${HA_BACKEND:-hijauku-backend}
HA_VOLUME=${HA_VOLUME:-hijauku_private-files}
HA_PORT=${HA_PORT:-8076}
HA_ROUTER="$HA_PREFIX-router"
HA_PUBLIC_URL=${HA_PUBLIC_URL:-https://hijauku.genfity.my.id}
HA_ROUTER_IMAGE=${HA_ROUTER_IMAGE:-haproxy:3.2-alpine@sha256:6e68cf7542cc9e23f052ce6bf95af9d3373685fe1f766caa58a6620188f34099}
HA_DIR="$PWD/router"

slot_container() { printf '%s-%s\n' "$HA_PREFIX" "$1"; }
valid_slot() { case "$1" in blue|green) return 0;; *) return 1;; esac; }
router_running() { [ "$(docker inspect --format '{{.State.Running}}' "$HA_ROUTER" 2>/dev/null || true)" = true ]; }
ctl() {
    python3 - "$HA_DIR/admin.sock" "$*" <<'PY'
import socket,sys
with socket.socket(socket.AF_UNIX,socket.SOCK_STREAM) as sock:
    sock.settimeout(5)
    sock.connect(sys.argv[1])
    sock.sendall((sys.argv[2]+"\n").encode())
    sock.shutdown(socket.SHUT_WR)
    while True:
        data=sock.recv(65536)
        if not data: break
        sys.stdout.buffer.write(data)
PY
}
active_slot() {
    if router_running; then
        ctl 'show map /runtime/active.map' | awk '$2=="active" {print $3}'
    else
        [ -f "$HA_DIR/active.map" ] || return 1
        awk '$1=="active" {print $2}' "$HA_DIR/active.map"
    fi
}
slot_ip() {
    subnet=$(docker network inspect "$HA_BACKEND" --format '{{range .IPAM.Config}}{{println .Subnet}}{{end}}' | grep -m1 '^[0-9]')
    python3 -c 'import ipaddress,sys; n=ipaddress.IPv4Network(sys.argv[1]); assert n.prefixlen <= 28; print(n[-3 if sys.argv[2]=="blue" else -4])' "$subnet" "$1"
}
slot_image() { docker inspect --format '{{.Config.Image}}' "$(slot_container "$1")"; }
healthy() { [ "$(docker inspect --format '{{.State.Health.Status}}' "$(slot_container "$1")" 2>/dev/null || true)" = healthy ]; }
wait_healthy() {
    for attempt in $(seq 1 60); do
        if healthy "$1"; then return 0; fi
        [ "$(docker inspect --format '{{.State.Running}}' "$(slot_container "$1")" 2>/dev/null || true)" = true ] || return 1
        sleep 2
    done
    return 1
}
limit_half() { docker update --cpus .5 --memory 512m --memory-swap 512m "$(slot_container "$1")" >/dev/null; }
limit_full() { docker update --cpus 1 --memory 1g --memory-swap 1g "$(slot_container "$1")" >/dev/null; }
start_slot() {
    valid_slot "$1" || return 1
    name=$(slot_container "$1")
    slot_image_ref=$2
    [ "$(active_slot 2>/dev/null || true)" != "$1" ] || return 1
    if docker container inspect "$name" >/dev/null 2>&1; then docker rm -f "$name" >/dev/null || return 1; fi
    docker run --pull never -d --name "$name" --network "$HA_NETWORK" --env-file "$PWD/runtime.env" \
        --restart unless-stopped --cpus .5 --memory 512m --memory-swap 512m \
        --mount "type=volume,src=$HA_VOLUME,dst=/var/www/html/storage/app/private" \
        --health-cmd "php -r 'exit(@file_get_contents(\"http://127.0.0.1/login\") === false ? 1 : 0);'" \
        --health-interval 5s --health-timeout 8s --health-retries 5 --health-start-period 20s \
        --log-opt max-size=10m --log-opt max-file=3 "$slot_image_ref" >/dev/null || return 1
    docker network connect --ip "$(slot_ip "$1")" "$HA_BACKEND" "$name"
}
write_route() {
    valid_slot "$1" || return 1
    mkdir -p "$HA_DIR"
    printf 'active %s\n' "$1" > "$HA_DIR/active.map.new"
    mv "$HA_DIR/active.map.new" "$HA_DIR/active.map"
}
start_router() {
    test -s "$HA_DIR/active.map" || return 1
    cat > "$HA_DIR/haproxy.cfg" <<EOF
global
    maxconn 256
    nbthread 1
    stats socket /runtime/admin.sock mode 600 level admin
    log stdout format raw local0
defaults
    mode http
    log global
    timeout connect 3s
    timeout client 60s
    timeout server 60s
    timeout http-request 15s
    timeout queue 10s
    timeout check 5s

frontend incoming
    bind :80
    http-request set-var(txn.slot) str(active),map(/runtime/active.map)
    http-response set-header X-Hijauku-Slot %[var(txn.slot)]
    use_backend %[var(txn.slot)]
backend blue
    option httpchk GET /up
    server app $(slot_ip blue):80 check inter 2s rise 2 fall 3
backend green
    option httpchk GET /up
    server app $(slot_ip green):80 check inter 2s rise 2 fall 3
EOF
    docker run --pull never -d --name "$HA_ROUTER" --network "$HA_BACKEND" \
        --restart unless-stopped --cpus .1 --memory 64m --memory-swap 64m \
        --user "$(id -u):$(id -g)" --cap-drop ALL --security-opt no-new-privileges \
        --sysctl net.ipv4.ip_unprivileged_port_start=0 \
        -p "127.0.0.1:$HA_PORT:80" --mount "type=bind,src=$HA_DIR,dst=/runtime" \
        --log-opt max-size=5m --log-opt max-file=2 "$HA_ROUTER_IMAGE" haproxy -W -db -f /runtime/haproxy.cfg >/dev/null
}
# A liveness endpoint is not evidence that the Laravel web stack is ready.
# Do not follow redirects or print bodies/headers (cookies can contain secrets).
http_probe() (
    probe_base=$1
    wanted=$2
    expected_revision=${3:-}
    probe_kind=${4:-public}
    for path in /up / /login; do
        if [ "$probe_kind" = origin ]; then
            header=$(curl -sS --max-time 10 -H 'Host: hijauku.genfity.my.id' -H 'X-Forwarded-Proto: https' \
                -D - -o /dev/null -w '\nHIJAUKU_HTTP=%{http_code}\n' "$probe_base$path") || return 1
        else
            header=$(curl -sS --max-time 10 -H 'Cache-Control: no-cache, no-store' \
                -D - -o /dev/null -w '\nHIJAUKU_HTTP=%{http_code}\n' "$probe_base$path?probe=$(date +%s)-$") || return 1
        fi
        code=$(printf '%s\n' "$header" | awk -F= '/^HIJAUKU_HTTP=/ {code=$2} END {print code}')
        [ "$code" = 200 ] || { printf 'Probe %s %s returned HTTP %s\n' "$probe_kind" "$path" "${code:-unknown}" >&2; return 1; }
        actual=$(printf '%s\n' "$header" | tr -d '\r' | awk 'tolower($1)=="x-hijauku-slot:" {value=$2} END {print value}')
        valid_slot "$actual" || { echo 'Probe missing valid slot header.' >&2; return 1; }
        [ -n "$wanted" ] || wanted=$actual
        [ "$actual" = "$wanted" ] || { echo 'Probe slot mismatch.' >&2; return 1; }
        if [ -n "$expected_revision" ]; then
            revision_header=$(printf '%s\n' "$header" | tr -d '\r' | awk 'tolower($1)=="x-hijauku-revision:" {value=$2} END {print value}')
            [ "$revision_header" = "$expected_revision" ] || { echo 'Probe build revision mismatch.' >&2; return 1; }
        fi
    done
)
route_probe() {
    http_probe "http://127.0.0.1:$HA_PORT" "$1" "${2:-}" origin
}
public_probe() {
    [ "$HA_PUBLIC_URL" != disabled ] || return 0
    http_probe "$HA_PUBLIC_URL" "$1" "${2:-}" public
}
wait_route() {
    for attempt in $(seq 1 20); do
        if route_probe "$1"; then return 0; fi
        sleep 1
    done
    return 1
}
server_stat() {
    stats=$(ctl 'show stat') || return 1
    printf '%s\n' "$stats" | awk -F, -v backend="$1" -v server="$2" -v field="$3" '
      NR==1 { for (i=1;i<=NF;i++) if ($i==field) col=i }
      $1==backend && $2==server && col { print $col; found=1 }
      END { if (!found) exit 1 }'
}
wait_backend() {
    for attempt in $(seq 1 30); do
        if [ "$(server_stat "$1" app status 2>/dev/null || true)" = UP ]; then return 0; fi
        sleep 1
    done
    return 1
}
set_live_route() {
    valid_slot "$1" || return 1
    write_route "$1" || return 1
    answer=$(ctl "set map /runtime/active.map active $1") || return 1
    [ -z "$(printf '%s' "$answer" | tr -d '[:space:]')" ] &&
        [ "$(active_slot)" = "$1" ] && wait_route "$1"
}
switch_slot() {
    target=$1
    old_route=$(active_slot)
    valid_slot "$old_route" && valid_slot "$target" && healthy "$target" && wait_backend "$target" || return 1
    if set_live_route "$target"; then return 0; fi
    echo 'Route switch failed; restoring old runtime map.' >&2
    set_live_route "$old_route" || return 1
    return 1
}
# Stop only after HAProxy reports the previous backend has no active sessions.
drain_slot() {
    retiring=$1
    quiet=0
    for attempt in $(seq 1 60); do
        sessions=$(server_stat "$retiring" BACKEND scur) || return 1
        if [ "$sessions" = 0 ]; then quiet=$((quiet+1)); else quiet=0; fi
        if [ "$quiet" -ge 3 ]; then
            [ "$(active_slot)" != "$retiring" ] || return 1
            docker stop -t 20 "$(slot_container "$retiring")" >/dev/null || return 1
            return 0
        fi
        sleep 1
    done
    echo 'Previous backend still draining; retain both at half budget.' >&2
    return 1
}
record_image() {
    printf '%s\n' "$2" > "$1.new"
    mv "$1.new" "$1"
}
rollout() {
    next_image=$1
    revision=$2
    old_slot=$(active_slot)
    valid_slot "$old_slot" && healthy "$old_slot" && route_probe "$old_slot" || return 1
    old_image=$(slot_image "$old_slot")
    case "$old_slot" in blue) new_slot=green;; green) new_slot=blue;; esac
    if [ "$(docker inspect --format '{{.State.Running}}' "$(slot_container "$new_slot")" 2>/dev/null || true)" = true ]; then
        drain_slot "$new_slot" || return 1
    fi
    limit_half "$old_slot" || return 1
    if ! start_slot "$new_slot" "$next_image" || ! wait_healthy "$new_slot" || ! wait_backend "$new_slot"; then
        echo 'Candidate failed before traffic switch; retain old slot.' >&2
        docker rm -f "$(slot_container "$new_slot")" >/dev/null 2>&1 || true
        limit_full "$old_slot" || true
        record_image failed-image "$revision"
        return 1
    fi
    if ! switch_slot "$new_slot" || ! public_probe "$new_slot" "$revision"; then
        echo 'Post-switch verification failed; rolling traffic back.' >&2
        if [ "$(active_slot)" != "$old_slot" ]; then
            switch_slot "$old_slot" || { echo 'Rollback route failed; leaving both slots running.' >&2; return 1; }
        fi
        wait_route "$old_slot" || return 1
        if drain_slot "$new_slot"; then limit_full "$old_slot" || true; fi
        record_image failed-image "$revision"
        return 1
    fi
    record_image previous-image "$old_image"
    record_image current-image "$next_image"
    rm -f failed-image
    if drain_slot "$old_slot"; then limit_full "$new_slot" || return 1; fi
    printf 'Active revision %s on %s\n' "$revision" "$new_slot"
}
