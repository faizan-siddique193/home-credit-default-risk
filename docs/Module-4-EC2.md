# Module 4 · CreditLens on AWS EC2

The [Terraform stack](../infra/ec2/main.tf) creates an isolated VPC, a public subnet and internet gateway, a security group, an imported SSH public key, an Ubuntu 24.04 x86-64 instance and an automatically assigned public IPv4 address. The default is a t3.medium with 32 GiB of encrypted gp3 storage. The [verified Sydney deployment](evidence/module-4/README.md) overrides the default with t3.small. Review regional costs, quotas and the expected demo period before provisioning.

```text
Internet → public IPv4 address → Caddy 443 → Next.js 3000 → PHP 80 → Python worker
              │              │                       └─ account records
              │              └─ certificate volume
              ├─ 80 redirects to HTTPS
              └─ 22 restricted to one admin /32
```

Only Caddy publishes web ports. The [EC2 overlay](../deploy/ec2/compose.ec2.yml) removes both local application port mappings and all build contexts. It sets a single HTTPS origin and secure session cookies. The database-free demo uses synthetic accounts and records. Restrict the public demonstration window and monitor registrations and resource use.

## Current deployment

The active stack uses `stable_ip = true` in the ignored terraform.tfvars.json. Keep this variable and the local state when planning changes. The Terraform-managed Elastic IP remains allocated through stops and starts. Releasing it invalidates the public hostname. Caddy renews certificates using its persistent volume. The current host runs continuously with Docker enabled and the shutdown timer disabled.

For a replacement host only, the bootstrap defaults to a six-hour demo. To opt into continuous operation on that host after verifying the available credits, run `sudo systemctl disable --now creditlens-stop.timer` and `sudo systemctl enable --now docker`. Use the Terraform public_ip output for the new hostname. Check the credit balance and plan end date in AWS Settings. IPv4 and storage consume credits even if the instance stops.

## Timed demo defaults

Use the creditlens profile in ap-southeast-2 (Sydney) and one on-demand t3.small with standard CPU credits. Preserve the local terraform.tfvars.json and state for this deployment. Use a $1 monitoring target for a six-hour demonstration and check the current account pricing first. This is not an enforced spending cap. [EC2](https://aws.amazon.com/ec2/instance-types/t3/), [public IPv4](https://aws.amazon.com/vpc/pricing/), [gp3](https://aws.amazon.com/ebs/pricing/) and transfer charges depend on usage and account credits.

Cloud-init enables a systemd poweroff timer six hours after each boot. Confirm it with `systemctl list-timers creditlens-stop.timer`. A reboot restarts that window. Verify stopping in EC2, particularly if cloud-init failed. After stopping, storage still incurs charges. Terminate through Terraform after preserving the required evidence. A stop and start can change the address. Update DNS, rerun the deployment with the current host and update any saved URL.

## 1. Verify the configuration without connecting to AWS

Run in PowerShell from the repository root with Terraform 1.9 or later in the 1.x series.

```powershell
terraform -chdir=infra/ec2 init -backend=false
terraform -chdir=infra/ec2 fmt -check
terraform -chdir=infra/ec2 validate
terraform -chdir=infra/ec2 test
```

The tests mock AWS. CI does not run Terraform apply. It also starts the EC2 proxy on a disposable Linux runner using a local test CA. That test does not prove internet reachability.

## 2. Prepare an authenticated release

Use a reviewed version tag containing Module 3 authentication and the Module 4 packaging workflow. The old v1.0.0 registry images lack account protection. Do not deploy them publicly. A version tag triggers the [integration gate](../.github/workflows/integration-e2e.yml). On success, the [publisher](../.github/workflows/publish-container-images.yml) pushes both images and checks their source revision, health and authenticated inference on a fresh runner before packaging.

From the successful tag run, confirm its tag, source SHA and conclusion before downloading the artifact. Keep the release tarball as a rollback copy.

```powershell
$run = Read-Host 'Successful release run ID'
gh run view $run --json headBranch,headSha,conclusion,url
gh run download $run -n creditlens-ec2 -D deploy/ec2/local
```

## 3. Review the AWS plan and provision

Set a budget alert first. Authenticate with a local AWS profile that can read the Canonical AMI parameter and manage the listed EC2 and VPC resources. Keep AWS credentials, private keys, Terraform state and plans outside Git. Secure the local state and keep it for teardown. The account ID guard prevents applying to a different account.

```powershell
$env:AWS_PROFILE = Read-Host 'Local AWS profile'
$env:TF_VAR_public_key = (Get-Content "$HOME/.ssh/id_ed25519.pub" -Raw).Trim()
if (!(Test-Path infra/ec2/terraform.tfvars)) {
    Copy-Item infra/ec2/terraform.tfvars.example infra/ec2/terraform.tfvars
}
```

Edit the ignored terraform.tfvars with the authorized account, region, instance size and your current public IPv4 address followed by /32. Use your own key pair if the example key path differs. Review all additions and any replacements before approving the saved plan. Applying the plan starts billable resources.

```powershell
terraform -chdir=infra/ec2 plan -out=deploy.tfplan
terraform -chdir=infra/ec2 show deploy.tfplan
terraform -chdir=infra/ec2 apply deploy.tfplan
$ip = terraform -chdir=infra/ec2 output -raw public_ip
$server = "ubuntu@$ip"
$key = "$HOME/.ssh/id_ed25519"
```

Create an A record for a hostname you control pointing to the public IPv4 address. For a temporary demo without a domain, a public wildcard DNS service such as [sslip.io](https://sslip.io/) can resolve a name like 192-0-2-10.sslip.io. Substitute the real IPv4 address with dots changed to hyphens. This depends on third-party DNS and certificate availability. Use synthetic data only and retire the URL before the IP is released. Remove conflicting IPv6 records. Verify the SSH host key against the instance console output before accepting it. The [bootstrap](../infra/ec2/bootstrap.sh) installs Docker Engine and the Compose plugin. Check cloud-init before copying the release.

```powershell
ssh -i $key $server 'cloud-init status --wait && sudo docker version && sudo docker compose version'
ssh -i $key $server 'mkdir -p -m 700 ~/creditlens-upload'
scp -i $key deploy/ec2/local/creditlens-ec2.tar.gz deploy/ec2/local/creditlens-ec2.tar.gz.sha256 "${server}:creditlens-upload/"
ssh -i $key $server
```

## 4. Start the release on EC2

Run on Ubuntu. For private packages use an account with read permission and authenticate interactively with `sudo docker login ghcr.io` before deployment. Use a read-only credential and log out after pulling. Keep credentials out of scripts, Terraform and evidence. Replace the hostname below with the actual DNS record.

```bash
cd ~/creditlens-upload
sha256sum -c creditlens-ec2.tar.gz.sha256
tar -xzf creditlens-ec2.tar.gz
cat revision.txt verified-digests.txt
sudo bash deploy/ec2/deploy.sh credit.example.org
sudo docker logout ghcr.io
sudo docker ps
sudo docker stats --no-stream
```

Compare revision.txt to the successful release SHA. The [deployment script](../deploy/ec2/deploy.sh) validates both digests, verifies their revision labels and runs Compose with builds disabled. Caddy obtains a public certificate once DNS and port forwarding work. Releases, the current link and the previous link live under /opt/creditlens. The same project name keeps volumes across releases.

## 5. Verify from a separate network

Use the public hostname from a machine outside AWS. Check the browser address bar and the developer tools network panel for the live prediction response. Use only disposable test inputs. Each run creates a test account.

```powershell
$env:DEMO_URL = 'https://credit.example.org'
python scripts/check_https.py $env:DEMO_URL
$env:EVIDENCE_DIR = 'deploy/ec2/local/browser'
$env:CHROME_BIN = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
python -m pip install playwright==1.66.0
python scripts/check_scoring_ui.py
```

The HTTPS check verifies redirect, certificate trust, sign-in, cookie flags, model output, history and logout. Record the single-request time as a sample only. Repeat after an authorized reboot. Verify from EC2 configuration that no rules expose ports 3000 or 8000 and SSH only admits the specified administrator IP. Collect [submission evidence](evidence/module-4/README.md).

## 6. Roll back and clean up

Before upgrades, take an access-controlled backup of the records volume while writes are paused. Keep a known successful archive. A failed startup or HTTPS health check triggers a return to the previous local Compose release when available. The first failed deploy stops its stack. Pull or revision failures occur before replacing services. For manual rollback, repeat step 4 with the previous verified archive. Test compatible data formats before restoring a backup.

On the EC2 host, stop services with `sudo bash -c 'cd /opt/creditlens/current && docker compose -p creditlens -f docker-compose.yml -f deploy/ec2/compose.ec2.yml down'`. Stopping services alone leaves billable infrastructure. After assessment, preserve permitted evidence and backups, remove DNS and review the destroy plan in the original Terraform workspace. Destroying the instance deletes the root volume including records and certificates.

```powershell
terraform -chdir=infra/ec2 plan -destroy -out=cleanup.tfplan
terraform -chdir=infra/ec2 show cleanup.tfplan
# Only after explicit approval of teardown
terraform -chdir=infra/ec2 apply cleanup.tfplan
```

Verify instance termination and release of the public IPv4 address in AWS.

## References

- [AWS security group examples](https://docs.aws.amazon.com/AWSEC2/latest/UserGuide/security-group-rules-reference.html)
- [Canonical Ubuntu image selection](https://ubuntu.com/aws/docs/aws-how-to/instances/find-ubuntu-images/)
- [Docker installation on Ubuntu](https://docs.docker.com/engine/install/ubuntu/)
- [Caddy automatic HTTPS](https://caddyserver.com/docs/automatic-https)
