#!/bin/sh
# One-time cutover. With a bundle argument, install the new controller under the same lock.
set -eu
cd "$(dirname "$0")"
umask 077
exec 9>release.lock
flock -w 180 9
. ./ha-runtime.sh
legacy=hijauku-web
bundle=${1:-}
backup_dir=
[ "$HA_PREFIX" = hijauku ] && [ "$HA_NETWORK" = genfity-edge ] || exit 1
test -s current-image
image=$(cat current-image)
test "$(docker inspect --format '{{.State.Health.Status}}' "$legacy")" = healthy
if router_running; then echo 'Router already exists; inspect before retrying.' >&2; exit 1; fi
if [ -f "$HA_DIR/active.map" ]; then echo 'Router configuration already exists; inspect before retrying.' >&2; exit 1; fi
if [ -n "$bundle" ]; then
    sh -n "$bundle/release.sh"
    sh -n "$bundle/schedule.sh"
    backup_dir="$PWD/config-before-ha-$(date -u +%Y%m%dT%H%M%SZ)"
    mkdir "$backup_dir"
    cp -p release.sh schedule.sh "$backup_dir/"
fi
if ! docker network inspect "$HA_BACKEND" >/dev/null 2>&1; then
    docker network create --subnet "${HA_BACKEND_SUBNET:-172.30.254.0/28}" "$HA_BACKEND" >/dev/null
fi
docker update --cpus .5 --memory 512m --memory-swap 512m "$legacy" >/dev/null
ok=false
legacy_disconnected=false
cleanup() {
    result=$?
    if [ "$ok" != true ]; then
        echo 'Initial cutover unsuccessful; restoring legacy origin.' >&2
        if [ -n "$backup_dir" ]; then
            cp -p "$backup_dir/release.sh" release.sh
            cp -p "$backup_dir/schedule.sh" schedule.sh
        fi
        if [ "$legacy_disconnected" = true ]; then
            docker network connect --alias hijauku-web "$HA_NETWORK" "$legacy" || true
        fi
        docker start "$legacy" >/dev/null 2>&1 || true
        docker rm -f "$HA_ROUTER" "$(slot_container blue)" >/dev/null 2>&1 || true
        docker update --cpus 1 --memory 1g --memory-swap 1g "$legacy" >/dev/null || true
        rm -f "$HA_DIR/active.map" "$HA_DIR/admin.sock"
    fi
    exit "$result"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
start_slot blue "$image"
wait_healthy blue
write_route blue
start_router
wait_route blue
# Router is already serving the same verified image before it joins the tunnel network.
docker network connect --alias hijauku-web "$HA_NETWORK" "$HA_ROUTER"
sleep 20
docker network disconnect "$HA_NETWORK" "$legacy"
legacy_disconnected=true
ready=false
for attempt in $(seq 1 15); do
    if public_probe blue; then ready=true; break; fi
    sleep 2
done
[ "$ready" = true ] || exit 1
if [ -n "$bundle" ]; then
    install -m 700 "$bundle/release.sh" release.sh.new
    mv release.sh.new release.sh
    install -m 700 "$bundle/schedule.sh" schedule.sh.new
    mv schedule.sh.new schedule.sh
fi
docker stop -t 30 "$legacy" >/dev/null
limit_full blue
record_image current-image "$image"
ok=true
echo 'Stable Cloudflare origin is now the router; blue is active.'
