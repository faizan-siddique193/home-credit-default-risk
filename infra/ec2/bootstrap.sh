#!/bin/bash
set -euo pipefail
# Limit each lab boot, including boots where package installation fails.
cat > /etc/systemd/system/creditlens-stop.timer <<'TIMER'
[Unit]
Description=Stop the CreditLens demo after six hours of uptime
[Timer]
OnBootSec=6h
Unit=creditlens-stop.service
[Install]
WantedBy=timers.target
TIMER
cat > /etc/systemd/system/creditlens-stop.service <<'SERVICE'
[Unit]
Description=Power off the lab instance
[Service]
Type=oneshot
ExecStart=/usr/bin/systemctl --no-block poweroff
SERVICE
systemctl daemon-reload
systemctl enable --now creditlens-stop.timer
export DEBIAN_FRONTEND=noninteractive
apt() { apt-get -o Acquire::Retries=5 -o DPkg::Lock::Timeout=180 "$@"; }
apt update
apt install -y ca-certificates curl
install -d -m 0755 /etc/apt/keyrings
curl -fsSL --retry 5 https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=amd64 signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu noble stable" > /etc/apt/sources.list.d/docker.list
apt update
apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
systemctl enable --now docker
docker version
docker compose version
install -d -m 0700 /opt/creditlens/releases
