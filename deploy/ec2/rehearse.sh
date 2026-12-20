#!/usr/bin/env bash
# On a disposable Linux CI runner, reuse images built by the Compose E2E job.
set -euo pipefail
export PUBLIC_HOST=localhost
BACKEND_IMAGE=$(docker compose config --images backend)
FRONTEND_IMAGE=$(docker compose config --images frontend | grep -- '-frontend:')
export BACKEND_IMAGE FRONTEND_IMAGE
stack=(docker compose -p creditlens-rehearsal -f docker-compose.yml -f deploy/ec2/compose.ec2.yml)
cleanup() {
  if [[ $? != 0 ]]; then "${stack[@]}" logs --tail 30; fi
  "${stack[@]}" down -v
}
trap cleanup EXIT
"${stack[@]}" config --format json | python -c '
import json,sys
services=json.load(sys.stdin)["services"]
for name in ("frontend","backend"):
    assert not services[name].get("ports") and not services[name].get("build")
assert {str(p["published"]) for p in services["proxy"]["ports"]} == {"80","443"}
assert services["backend"]["environment"]["SESSION_COOKIE_SECURE"] == "true"'
"${stack[@]}" up -d --no-build --wait --wait-timeout 180
for _ in {1..30}; do
  if "${stack[@]}" exec -T proxy cat /data/caddy/pki/authorities/local/root.crt > "$RUNNER_TEMP/creditlens-ca.pem" 2>/dev/null; then break; fi
  sleep 2
done
curl --cacert "$RUNNER_TEMP/creditlens-ca.pem" -fsS --retry 8 --retry-all-errors --retry-delay 2 https://localhost/api/health
python scripts/check_https.py https://localhost --ca "$RUNNER_TEMP/creditlens-ca.pem" | tee evidence/https.json
"${stack[@]}" ps > evidence/https-compose.txt
