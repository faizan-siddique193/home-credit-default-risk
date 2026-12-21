# Module 4 | Sydney deployment

**Sydney EC2 deployment** | [Score a synthetic applicant](https://52-63-176-69.sslip.io/score) | [PHP health](https://52-63-176-69.sslip.io/api/health)

The service uses an Elastic IP and automatically managed HTTPS. The six-hour timer was disabled on 21 December 2026. Availability depends on the running instance, AWS plan and third-party DNS. Use disposable credentials and synthetic inputs only.

## Current release · v1.1.1

[GitHub run 50755911989](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50755911989) verified both published images before packaging. The [running digests](review/deployment.txt) match [GHCR](review/verified-digests.txt). The [AWS status](review/aws.json) shows both checks passing, encrypted storage and IMDSv2 enforcement. [Inbound rules](review/inbound.png) show the redacted CLI response rendered in Chrome. [Runtime measurements](review/runtime.txt) are a single host observation.

The [scoring page](review/public-ui.png) and [PHP health check](review/php-health.png) returned [HTTP 200 over TLS 1.3](review/tls.txt) with the system trust store. The capture header adds the observed URL. [Browser results](review/browser.txt) cover registration, a session reload, standard and thin-file scores, [comparison](review/results.png), history, detail and logout. The mobile check used a 375 px viewport.

Three sequential external predictions returned 4.93% each. Median latency was 4.794 seconds (range 4.572 to 5.837), including network time. Each invocation of `scripts/check_https.py` used an independent synthetic account and the same [payload](../../../dataset/synthetic_request.json). Only the prediction request was timed. [First](review/score-1.json) · [Second](review/score-2.json) · [Third](review/score-3.json).

## Prior v1.1.0 continuous operation

The [host check](stable/availability.txt) records an inactive, disabled shutdown timer, Docker enabled at boot and three running services with restart policies. The [deployment](stable/deployment.txt) retained both v1.1.0 digests. External checks cover [TLS](stable/tls.txt), [authenticated inference](stable/https.json) and [browser scoring](stable/browser.txt).

## Earlier restart on 21 December 2026

The [same Sydney instance](restart/aws.json) received public IPv4 15.134.32.154. The administrator SSH rule was updated to the current single /32. Both [running images](restart/deployment.txt) matched the [v1.1.0 digests](v1.1.0/digests.txt) and reported healthy. Caddy passed the HTTPS health check 33 seconds after Compose startup. See the [timer and resource measurements](restart/runtime.txt) and [inbound rules from AWS CLI](restart/inbound.png).

The external browser verified [TLS 1.3 and HTTP 200](restart/tls.txt) on the [scoring page](restart/public-ui.png) and [PHP endpoint](restart/php-health.png). The screenshot header shows the observed URL. See the [API test](restart/https.json), [browser log](restart/browser.txt), [comparison](restart/applicant-comparison.png) and [history](restart/history.png).

## Original deployment on 20 December 2026

The following captures document the first session. Its public address has been released.

### Verified infrastructure

- [AWS CLI results](live/aws.json) show a running t3.small in ap-southeast-2c, both EC2 checks passing, IMDSv2 required and an encrypted 32 GiB gp3 disk. Terraform reported no drift after deployment.
- [Security group screenshot](live/inbound.png) shows the redacted AWS CLI inbound rules rendered in Chrome. TCP 22 accepts one administrator /32. Only TCP 80 and 443 are public. [Compose output](live/deployment.txt) confirms that Caddy alone publishes ports.
- [Host measurements](live/runtime.txt) capture Ubuntu 24.04.5, Docker 29.10.2, Compose 5.8.1, CPU, memory, disk, the timer and both deployed digests. Host memory use was 587 MiB at one observation. The six-hour timer restarts on boot. Stopped storage persists. See [teardown instructions](../../Module-4-EC2.md).

### External verification

Chrome returned [HTTP 200 over TLS 1.3](live/tls.txt) for the [scoring interface](live/public-ui.png) and [PHP health endpoint](live/php-health.png). The test adds the observed browser URL above each capture. No certificate bypass or private CA was used.

The [deployment](live/deployment.txt) reached HTTPS health in 36 seconds from container startup, excluding image pulls. The [external API test](live/https.json) checked redirection, secure cookies, inference, protected history and logout. One synthetic standard request from the workstation took 6.026 seconds with no deliberate warm-up. This includes network time. Its probability was 0.04930244.

The [browser journey](live/browser.txt) used a separate synthetic form example and returned 5.5% and 7%. Review the [comparison](live/applicant-comparison.png), [history](live/history.png), [details](live/detail.png) and [logout](live/signed-out.png).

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

The [HTTPS test](v1.1.0/https.json) used Caddy's local CA on the runner. It verified redirection, registration, login, secure cookies, prediction, protected history and logout. One synthetic prediction took 2.298 seconds and returned a 4.93% probability. See the separate EC2 observations above.

## Operations after assessment

The first timed stop and subsequent start preserved the stack. No rollback or teardown was performed. Preserve any required data and retire the stack when the assessment is complete.
