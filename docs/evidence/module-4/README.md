# Module 4 verification checklist

Use the [deployment guide](../../Module-4-EC2.md). The proposed instance is Ubuntu 24.04 on t3.medium with an encrypted 32 GiB gp3 disk. The proposed inbound rules are TCP 22 from one administrator /32 and TCP 80 and 443 from the internet. Application container ports have no public mappings.

## Repository checks

- [x] Terraform initialization and validation on Windows with AWS provider 6.75.0.
- [x] Two local mock plans checked network exposure, IMDSv2, encrypted storage and rejection of SSH from 0.0.0.0/0.
- [x] Compose configuration rendered without application port bindings or build contexts.
- [x] [Linux rehearsal](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50639603979) passed both infrastructure and container jobs. The [runner stack](https-compose.txt) used local build labels, not the published v1.0.0 images. The [HTTPS test](https.json) used the proxy's loopback interface and trusted its disposable local CA. It confirmed HTTP redirection, a secure HttpOnly session, a synthetic prediction and logout. The 2.132 second request is one runner observation, not an EC2 benchmark.
- [CI run history](https://github.com/faizan-siddique193/home-credit-default-risk/actions/workflows/integration-e2e.yml) includes the Linux infrastructure tests, release packaging rehearsal and local TLS test. The compose-evidence artifact holds https.json and https-compose.txt on success.

## Live evidence still required

- [ ] AWS account authorization, region, budget alert, demo dates, administrator IP and DNS hostname confirmed.
- [ ] Gated release containing login and the EC2 deployment bundle, with verified image digests.
- [ ] Redacted EC2 instance view with real type, OS, region, storage and health.
- [ ] Redacted security group screenshot showing administrator-only SSH and public web ports.
- [ ] Terminal output from cloud-init, Docker Engine, Compose and running services.
- [ ] Public HTTPS URL in the root README and live browser captures of the UI, PHP response and synthetic prediction.
- [ ] External HTTPS check output, observed latency with sample count, startup time, memory, CPU and disk measurements.
- [ ] Authorized reboot and rollback test using backed-up records.
- [ ] Post-assessment teardown and confirmation of released resources.

Do not publish private keys, AWS credentials, tokens, session cookies, account IDs, Terraform state or private administrator addresses. Use synthetic data throughout.
