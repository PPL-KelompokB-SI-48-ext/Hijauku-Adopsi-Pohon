#!/bin/sh
# Deterministic tests: no network, Docker, or real database.
set -eu
cd "$(dirname "$0")"
. ./ha-runtime.sh
expected=$(printf '%040d' 1)
scenario=healthy
curl() {
    for arg do url=$arg; done
    path=${url%%\?*}
    path=${path#*://}
    path=/${path#*/}
    code=200
    slot=green
    rev=$expected
    case "$scenario:$path" in
        root500:/|login500:/login) code=500;;
        redirect:/login) code=302;;
        wrongslot:/login) slot=blue;;
        wrongsha:/login) rev=old;;
        missingheader:/login) rev=;;
    esac
    printf 'HTTP/1.1 %s\r\nX-Hijauku-Slot: %s\r\nX-Hijauku-Revision: %s\r\n\r\nHIJAUKU_HTTP=%s\n' "$code" "$slot" "$rev" "$code"
}
http_probe https://fixture.invalid "" "$expected" public
http_probe http://127.0.0.1:8076 green "$expected" origin
for scenario in root500 login500 redirect wrongslot wrongsha missingheader; do
    if http_probe https://fixture.invalid "" "$expected" public; then
        echo "Incorrectly accepted $scenario" >&2
        exit 1
    fi
done
echo 'HTTP probe regression: PASS (8 scenarios)'
