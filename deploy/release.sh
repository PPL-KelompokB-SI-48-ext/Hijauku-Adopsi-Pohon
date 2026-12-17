#!/bin/sh
set -eu
cd "$(dirname "$0")"

repository=ghcr.io/ppl-kelompokb-si-48-ext/hijauku-adopsi-pohon
github_repository=PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon
api="https://api.github.com/repos/$github_repository"
retry=${1:-}
case "$retry" in ''|--retry) ;; *) echo "Usage: $0 [--retry]" >&2; exit 2;; esac
umask 077
exec 9>release.lock
flock -n 9 || exit 0
test -s runtime.env
. ./ha-runtime.sh
router_running || { echo "Blue-green router not initialized; run bootstrap-ha.sh." >&2; exit 1; }
work=$(mktemp -d "$PWD/.release.XXXXXX")
trap 'rm -rf "$work"' EXIT
trap 'exit 129' HUP
trap 'exit 130' INT
trap 'exit 143' TERM

# A published GitHub prerelease is the signal; the server never builds.
curl -fsS --retry 2 --max-time 20 "$api/releases?per_page=30" > "$work/releases.json"
tag=$(jq -r '[.[] | select(.draft == false and .prerelease == true and (.tag_name | test("^hijauku-deploy-[a-f0-9]{40}$"))) | select(any(.assets[]; .name == "release.json"))] | sort_by(.published_at, .id) | last | .tag_name // empty' "$work/releases.json")
[ -n "$tag" ] || { echo 'No verified release signal yet.'; exit 0; }
revision=${tag#hijauku-deploy-}
active=$(active_slot)
valid_slot "$active" || exit 1
current=$(slot_image "$active")
write_route "$active"
current_id=$(docker inspect --format '{{.Image}}' "$(slot_container "$active")")
current_revision=$(docker image inspect --format '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$current_id")
if [ "$revision" = "$current_revision" ] && [ "$retry" != '--retry' ]; then
    healthy "$active" && route_probe "$active" && public_probe "$active" "$revision" || {
        echo "Current revision is not ready: slot=$active revision=$current_revision; no automatic redeploy." >&2
        exit 1
    }
    case "$active" in blue) standby=green;; green) standby=blue;; esac
    if [ "$(docker inspect --format '{{.State.Running}}' "$(slot_container "$standby")" 2>/dev/null || true)" = true ]; then
        if drain_slot "$standby"; then limit_full "$active"; fi
    else
        limit_full "$active"
    fi
    exit 0
fi
if [ "$retry" != '--retry' ] && [ -s failed-image ] && [ "$(cat failed-image)" = "$revision" ]; then
    exit 0
fi
healthy "$active" && route_probe "$active" || { echo "Active backend unhealthy: slot=$active revision=$current_revision requested=$revision; operator recovery required (no migration or switch attempted)." >&2; exit 1; }
# Never accept a release without a successful push CI on main for this exact SHA.
curl -fsS --retry 2 --max-time 20 "$api/actions/workflows/ci.yml/runs?branch=main&event=push&head_sha=$revision&status=success&per_page=10" > "$work/ci.json"
jq -e --arg sha "$revision" 'any(.workflow_runs[]; .head_sha == $sha and .head_branch == "main" and .event == "push" and .conclusion == "success")' "$work/ci.json" >/dev/null
base="https://github.com/$github_repository/releases/download/$tag"
curl -fsSL --retry 2 --max-time 60 "$base/release.json" > "$work/release.json"
test "$(jq -r .sha "$work/release.json")" = "$revision"
next=$(jq -r .image "$work/release.json")
id=$(jq -r .image_id "$work/release.json")
printf '%s\n' "$next" | grep -Eq "^$repository@sha256:[a-f0-9]{64}$"
printf '%s\n' "$id" | grep -Eq '^sha256:[a-f0-9]{64}$'

# Classic Docker reports the config digest as Image ID. Docker 29's
# containerd image store may report the manifest digest instead.
# Verify the actual config bytes from a saved image when IDs differ.
image_matches() {
    ref=$1
    actual=$(docker image inspect --format '{{.Id}}' "$ref" 2>/dev/null) || return 1
    if [ "$actual" = "$id" ]; then return 0; fi
    actual=$(docker image save "$ref" | python3 "$PWD/image-config-digest.py") || return 1
    [ "$actual" = "$id" ]
}

checksum=$(jq -r .archive_sha256 "$work/release.json")
if printf '%s\n' "$checksum" | grep -Eq '^[a-f0-9]{64}$'; then
    # A published fallback archive means GHCR is private; avoid hanging pulls.
    next="$repository:$revision"
    if ! image_matches "$next"; then
        curl -fsSL --retry 2 --max-time 600 "$base/hijauku-image.tar.gz" -o "$work/image.tar.gz"
        printf '%s  %s\n' "$checksum" "$work/image.tar.gz" | sha256sum -c -
        docker load -i "$work/image.tar.gz"
    fi
else
    docker image inspect "$next" >/dev/null 2>&1 || timeout 120 docker pull "$next"
fi
image_matches "$next" || { echo 'Image config digest does not match verified release' >&2; exit 1; }
test "$(docker image inspect --format '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$next")" = "$revision"
printf 'Preparing revision %s\n' "$revision"

# Back up public schema before any migration; no credentials in logs/argv of host.
mkdir -p backups
backup="backups/$(date -u +%Y%m%dT%H%M%SZ)-$revision.dump"
url=$(sed -n 's/^DATABASE_URL=//p' runtime.env)
test -n "$url"
if ! printf '%s\n' "$url" | docker run --rm --pull never -i --network genfity-edge \
    --cpus 0.5 --memory 256m --entrypoint sh postgres:18-alpine \
    -c 'IFS= read -r url; exec pg_dump --dbname="$url" --schema=public --format=custom --no-owner --no-privileges' > "$backup.tmp"; then
    rm -f "$backup.tmp"
    echo 'Backup failed; migration not attempted.' >&2
    exit 1
fi
unset url
test -s "$backup.tmp"
docker run --rm --pull never -i --network none --cpus 0.5 --memory 256m \
    --entrypoint pg_restore postgres:18-alpine -l < "$backup.tmp" >/dev/null
mv "$backup.tmp" "$backup"

# The old backend remains live while the reviewed batch is applied.
if ! docker run --pull never --rm --network "$HA_NETWORK" --env-file runtime.env \
    --cpus .5 --memory 512m --memory-swap 512m \
    --mount "type=bind,src=$PWD/atomic-migrate.php,dst=/tmp/atomic-migrate.php,readonly" \
    "$next" php /tmp/atomic-migrate.php; then
    record_image failed-image "$revision"
    echo 'Migration failed; old backend stays active.' >&2
    exit 1
fi
rollout "$next" "$revision"
