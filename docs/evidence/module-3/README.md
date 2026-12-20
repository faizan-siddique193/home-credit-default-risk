# Module 3 verification

Two pushes to main on 20 December 2026 tested the [combined workflow](../../../.github/workflows/integration-e2e.yml). The deployment jobs both require the integration job to succeed.

| Revision | E2E result | Pages deployment |
|---|---|---|
| [1f1ba4e](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50636531643) | Deliberate failure at the end of the browser test | Skipped |
| [7971eff](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50636573501) | Passed after reverting the assertion | Succeeded |

The [failure log excerpt](probe.txt) shows the completed user journey followed by the deliberate assertion. The [GitHub job results](gate.json) include the skipped deployment and successful recovery. Both were main pushes eligible for Pages. GHCR is eligible only for version tags and was skipped on both runs. No release tag was created. The recovery tree matches the implementation commit d6028f7.

| Failure blocked Pages | Recovery deployed Pages |
|---|---|
| ![Failed E2E and skipped deployment](50636531643.png) | ![Passing E2E and successful deployment](50636573501.png) |

## PHP integration and data isolation

The hosted [Compose stack](compose-status.txt) was built from the recovery commit. Compose used the local default v1.0.0 image labels during the build. The previously published registry images still contain Module 2.

- [API checks](persistence.txt) covered CORS preflight, invalid input, a known synthetic probability, five explanations and persistence after container recreation. A second account saw an empty list and a 404 on the first account's record. The original account could retrieve it after signing in again.
- [PHP tests](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50636531666) covered duplicate registration, wrong passwords, session replacement, expiration, revoked cookies, anonymous requests and isolation of batch and single prediction details.
- The [Playwright log](browser.txt) shows the frontend comparison and account journey. The test registered a disposable account, signed in, reloaded the score page, checked empty input, submitted both variants, compared results, simulated a network failure, opened the history list and a specific record, signed out and verified a 401 on history.

| Synthetic results | Account history |
|---|---|
| ![Comparison](applicant-comparison.png) | ![History list](history.png) |
| ![Record details](detail.png) | ![Signed out](signed-out.png) |

See the [local setup and account instructions](../../../README.md#access-and-security). Static Pages hosts the offline interface. Use the Compose build from main for authenticated scoring.
