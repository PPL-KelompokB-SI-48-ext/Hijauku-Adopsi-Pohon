#!/bin/sh
# Run as an already-authorized host operator. Never reads runtime.env or prints raw logs.
set -eu
for slot in blue green; do
    name="hijauku-$slot"
    printf '%s\n' "$name"
    docker inspect --format 'state={{.State.Status}} health={{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}} image_id={{.Image}}' "$name" || continue
    image_id=$(docker inspect --format '{{.Image}}' "$name")
    docker image inspect --format 'revision={{index .Config.Labels "org.opencontainers.image.revision"}}' "$image_id"
    # Emit only recognized exception classes/SQLSTATEs. Never copy messages, URLs, SQL or headers.
    python3 -c '
import re,sys,collections,subprocess
try:
    proc=subprocess.run(["docker","logs","--since","30m","--tail","150",sys.argv[1]],capture_output=True,text=True,timeout=15)
except (OSError,subprocess.TimeoutExpired):
    print("logs=unavailable"); sys.exit(0)
if proc.returncode:
    print("logs=unavailable"); sys.exit(0)
print("logs=available")
data=(proc.stdout+"\n"+proc.stderr).replace(chr(92)*2,chr(92))
classes=collections.Counter(re.findall(r"(?<![A-Za-z0-9_])(?:[A-Z][A-Za-z0-9_]*\\)+(?:[A-Z][A-Za-z0-9_]*(?:Exception|Error)|Exception|Error)(?![A-Za-z0-9_])",data))
states=collections.Counter(re.findall(r"SQLSTATE\[([A-Z0-9]{5})\]",data))
print("exception_classes="+str(dict(classes.most_common(10))))
print("sqlstates="+str(dict(states.most_common(10))))
' "$name"
done
for path in /up / /login; do
    code=$(curl -sS --max-time 8 -o /dev/null -w '%{http_code}' -H 'Host: hijauku.genfity.my.id' -H 'X-Forwarded-Proto: https' "http://127.0.0.1:8076$path" || true)
    printf 'origin %s HTTP %s\n' "$path" "${code:-unknown}"
done
