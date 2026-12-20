#!/usr/bin/env bash
set -euo pipefail
mkdir -p evidence
inventory=evidence/inventory.ini
docker compose "$@" ps --status running --format '{{.Service}} {{.Name}}' > evidence/services.txt
for service in frontend backend; do grep -q "^$service " evidence/services.txt; done
{
  echo '[application]'
  awk '{print $2 " ansible_host=" $2}' evidence/services.txt
  sed -n '/^\[application:vars\]/,$p' ansible/inventory.ini
} > "$inventory"
export ANSIBLE_NOCOLOR=1
ansible --version | head -n 1 > evidence/versions.txt
ansible-galaxy collection list community.docker | grep '^community.docker ' >> evidence/versions.txt
ansible-inventory -i "$inventory" --graph
play=(ansible-playbook -i "$inventory" ansible/install_monitoring.yml)
"${play[@]}" --syntax-check
docker compose "$@" ps --status running -q | sort > evidence/before.ids
for run in 1 2; do
  "${play[@]}" | tee "evidence/run-$run.txt"
done
while read -r service container; do
  grep -E "^$container +: +ok=[1-9][0-9]* +changed=0 +unreachable=0 +failed=0" evidence/run-2.txt
  docker exec "$container" curl --version >/dev/null
  if [[ $service == frontend ]]; then test "$(docker exec "$container" id -u)" != 0; fi
done < evidence/services.txt
docker compose "$@" ps --status running -q | sort | diff -u evidence/before.ids -
rm evidence/before.ids
docker compose "$@" ps --status running --format '{{.Service}} {{.Name}}' | sort | diff -u <(sort evidence/services.txt) -
