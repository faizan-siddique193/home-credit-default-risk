#!/usr/bin/env bash
set -euo pipefail
# GitHub release verification produces verified-digests.txt on a clean runner.
python3 deploy/ec2/release.py verified-digests.txt >/dev/null
git rev-parse HEAD > revision.txt
tar -czf creditlens-ec2.tar.gz revision.txt verified-digests.txt docker-compose.yml \
    deploy/ec2/{Caddyfile,compose.ec2.yml,release.py,deploy.sh}
sha256sum creditlens-ec2.tar.gz > creditlens-ec2.tar.gz.sha256
