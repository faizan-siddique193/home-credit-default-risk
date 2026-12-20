#!/usr/bin/env bash
# Run only from an authenticated release artifact on the intended Ubuntu host.
set -euo pipefail
umask 077
cd "$(dirname "$0")/../.."
root=/opt/creditlens
host=${1:?Usage: sudo bash deploy/ec2/deploy.sh app.example.org}
[[ $EUID == 0 && $host =~ ^([a-z0-9][a-z0-9-]*\.)+[a-z]{2,63}$ ]] || { echo "Root and a DNS hostname are required"; exit 1; }
exec 9>/run/creditlens-deploy.lock
flock -n 9 || { echo "Deployment already running"; exit 1; }
revision=$(cat revision.txt)
[[ $revision =~ ^[0-9a-f]{40}$ ]]
install -d -m 0700 "$root/releases"
previous=$(readlink -f "$root/current" || true)
release=$(mktemp -d "$root/releases/$revision.XXXXXX")
install -D -m 0600 deploy/ec2/Caddyfile "$release/deploy/ec2/Caddyfile"
install -m 0600 deploy/ec2/compose.ec2.yml "$release/deploy/ec2/"
install -m 0600 docker-compose.yml revision.txt verified-digests.txt "$release/"
python3 deploy/ec2/release.py verified-digests.txt > "$release/.env"
echo "PUBLIC_HOST=$host" >> "$release/.env"

compose() {
    (cd "$1"; shift; docker compose -p creditlens -f docker-compose.yml -f deploy/ec2/compose.ec2.yml "$@")
}
compose "$release" config --quiet
compose "$release" pull
for service in backend frontend; do
    image=$(compose "$release" config --images "$service" | grep "home-credit-default-risk-$service@")
    actual=$(docker image inspect "$image" --format '{{ index .Config.Labels "org.opencontainers.image.revision" }}')
    [[ $actual == "$revision" ]] || { echo "Image revision mismatch"; exit 1; }
done

started=$SECONDS
if compose "$release" up -d --no-build --wait --wait-timeout 240 &&
    curl -fsS --retry 18 --retry-all-errors --retry-delay 5 --max-time 10 "https://$host/api/health" | grep -q creditlens-api; then
    ln -sfn "$release" "$root/current"
    if [[ -d $previous ]]; then ln -sfn "$previous" "$root/previous"; fi
    echo "Healthy $revision after $((SECONDS-started)) seconds from container startup"
    compose "$release" ps
else
    echo "Health check failed. Reverting the stack." >&2
    if [[ -d $previous ]]; then
        compose "$previous" up -d --no-build --wait --wait-timeout 240
    else
        compose "$release" down
    fi
    exit 1
fi
