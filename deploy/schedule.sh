#!/bin/sh
set -eu
cd "$(dirname "$0")"
. ./ha-runtime.sh
slot=$(active_slot) || exit 0
valid_slot "$slot" || exit 1
if healthy "$slot"; then
    docker exec --user www-data "$(slot_container "$slot")" php artisan schedule:run --no-interaction
fi
