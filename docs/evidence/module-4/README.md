# Module 4 verification checklist

Use the [deployment guide](../../Module-4-EC2.md). The proposed instance is Ubuntu 24.04 on t3.medium with an encrypted 32 GiB gp3 disk. The proposed inbound rules are TCP 22 from one administrator /32 and TCP 80 and 443 from the internet. Application container ports have no public mappings.

## Repository checks

- [x] Terraform initialization and validation on Windows with AWS provider 6.75.0.
- [x] Two local mock plans checked network exposure, IMDSv2, encrypted storage and rejection of SSH from 0.0.0.0/0.
- [x] Compose configuration rendered without application port bindings or build contexts.
- [x] [Linux rehearsal](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50639603979) passed both infrastructure and container jobs. The [runner stack](https-compose.txt) used local build labels, not the published v1.0.0 images. The [HTTPS test](https.json) used the proxy's loopback interface and trusted its disposable local CA. It confirmed HTTP redirection, a secure HttpOnly session, a synthetic prediction and logout. The 2.132 second request is one runner observation, not an EC2 benchmark.
- [CI run history](https://github.com/faizan-siddique193/home-credit-default-risk/actions/workflows/integration-e2e.yml) includes the Linux infrastructure tests, release packaging rehearsal and local TLS test. The compose-evidence artifact holds https.json and https-compose.txt on success.

## Verified v1.1.0 deployment bundle

The [versioned workflow](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50640280860) built and verified the application from `853e32be073d5a914964da474c76689b74423e7d`. Both registry manifests were available without signing in. The downloaded EC2 archive matched the release checksum.

- Archive SHA-256 `222b9609e0fcc504257cf3ea34f138afc48796eb95a602b56ae8c7805f905e94`
- `ghcr.io/faizan-siddique193/home-credit-default-risk-backend@sha256:081ae9fcdc37a55f3e3049bba4cb03c4ee36cb33ab5ddcef8d6d50a719be92e1`
- `ghcr.io/faizan-siddique193/home-credit-default-risk-frontend@sha256:55de6c715db66a2451c22f673f6a71a60dc2035fce501c273df0de15d5369347`

The [v1.1.0 HTTPS rehearsal](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50647921886) pulled both tags anonymously, checked their [digests](v1.1.0/digests.txt) and source revision, and ran the release Compose configuration with host ports disabled. Both [application containers](v1.1.0/https-compose.txt) reported healthy.

The [HTTPS test](v1.1.0/https.json) used Caddy's local CA on the runner. It verified redirection, registration, login, secure cookies, prediction, protected history and logout. One synthetic prediction took 2.298 seconds and returned a 4.93% probability. Public certificate trust, EC2 performance and internet reachability remain unverified.

## Live evidence still required

- [ ] AWS account authorization, region, budget alert, demo dates, administrator IP and DNS hostname confirmed.
- [x] Gated release containing login and the EC2 deployment bundle, with verified image digests.
- [ ] Redacted EC2 instance view with real type, OS, region, storage and health.
- [ ] Redacted security group screenshot showing administrator-only SSH and public web ports.
- [ ] Terminal output from cloud-init, Docker Engine, Compose and running services.
- [ ] Public HTTPS URL in the root README and live browser captures of the UI, PHP response and synthetic prediction.
- [ ] External HTTPS check output, observed latency with sample count, startup time, memory, CPU and disk measurements.
- [ ] Authorized reboot and rollback test using backed-up records.
- [ ] Post-assessment teardown and confirmation of released resources.

Do not publish private keys, AWS credentials, tokens, session cookies, account IDs, Terraform state or private administrator addresses. Use synthetic data throughout.
