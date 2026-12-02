#!/bin/sh
set -eu

cd "$(dirname "$0")"

channel=ghcr.io/ppl-kelompokb-si-48-ext/hijauku-adopsi-pohon:main
repository=${channel%:main}
retry=${1:-}

case "$retry" in
    ''|--retry) ;;
    *) printf 'Usage: %s [--retry]\n' "$0" >&2; exit 2 ;;
esac

umask 077
exec 9>release.lock
flock -n 9 || exit 0
test -s runtime.env

# Successful builds publish this channel. Docker reuses local layers.
docker pull "$channel" >/dev/null
next=$(docker image inspect --format '{{range .RepoDigests}}{{println .}}{{end}}' "$channel" \
    | grep -m1 -E "^$repository@sha256:[a-f0-9]{64}$")

current=
if [ -s current-image ]; then
    current=$(cat current-image)
fi

if [ "$next" = "$current" ] && [ "$retry" != "--retry" ]; then
    exit 0
fi

if [ "$retry" != "--retry" ] && [ -s failed-image ] && [ "$(cat failed-image)" = "$next" ]; then
    exit 0
fi

revision=$(docker image inspect --format '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$next")
printf '%s' "$revision" | grep -Eq '^[a-f0-9]{40}$'
printf 'Preparing revision %s\n' "$revision"

export HIJAUKU_IMAGE_REF="$next"
# Migrate before switching containers. Releases must keep migrations compatible
# with the previous image until the replacement is healthy.
if ! docker compose run --pull never --no-deps --rm app php artisan migrate --force --no-interaction; then
    printf '%s\n' "$next" > failed-image
    exit 1
fi

if docker compose up --pull never -d --wait --wait-timeout 120 app \
    && curl --fail --silent --show-error --output /dev/null --max-time 10 http://127.0.0.1:8074/login; then
    printf '%s\n' "$next" > current-image.new
    mv current-image.new current-image
    rm -f failed-image
    printf 'Active revision %s\n' "$revision"
    exit 0
fi

printf '%s\n' "$next" > failed-image
if [ -n "$current" ] && [ "$current" != "$next" ]; then
    printf 'Restoring the previous application image.\n' >&2
    export HIJAUKU_IMAGE_REF="$current"
    docker compose up --pull never -d --wait --wait-timeout 120 app
fi
exit 1
