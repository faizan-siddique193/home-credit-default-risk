# CreditLens DevOps capstone implementation plan

This plan maps the five 20-mark modules in the Semester VII Fall 2026 brief to the current Home-Credit monorepo. It describes proposed work. Check boxes only after collecting evidence. The brief lists 19 December 2026 at 11:59 PM and requests a GitHub repository and project PDF. Confirm the applicable submission window with the course. Do not assume an extension.

## Delivery order

| Milestone | Work | Exit condition |
|---|---|---|
| A | Baseline, dataset and independent checks | Each tier can fail independently |
| B | Reproducible containers | A clean checkout serves a real prediction via PHP |
| C | User flows and integration gate | A failing test demonstrably prevents release |
| D | EC2 rollout | A remote browser completes the same flow over HTTPS |
| E | Ansible, manuscript and submission | Second automation run makes no changes and every rubric claim links to evidence |

Start the manuscript outline during A. Rehearse Ansible locally after B. Collect cloud measurements during D before finishing the paper. Keep evidence under `docs/evidence/module-1/` through `module-5/`. Record commit SHA, environment, command or workflow URL, date and result. Redact secrets, cookies and personal data. Existing screenshots in `docs/evidence/compose/` need revalidation against the final PHP stack.

## Module 1 — Source control, dataset and separate CI · 20 marks

1. [ ] Record the starting commit, branch, repository URL and existing workflow results. Reconcile the different repository names in README and Compose with the actual GitHub remote. Use the monorepo layout, with `main` for releases, `develop` for integration and short-lived `feature/*` branches merged by pull request. Check tracked files for secrets, local databases, virtual environments and generated dependencies.
2. [ ] Create `dataset/README.md` with source, access conditions, checksums, schema, target definition, missing-value handling and reproduction commands. Keep the existing `data/` input paths working. Place the dictionary and a preprocessing entry point in `dataset/`, reusing `docs/data_dictionary.csv` and `src/ml/preprocessing.py`. Keep one authoritative copy of each.
3. [ ] Obtain the approved competition files through authorized access. The local originals passed the [source checks](evidence/module-1/README.md). The public projection is limited to grouped values. Verify 307,511 labeled rows and 48,744 unlabeled rows. Measure file sizes and check redistribution permission. Include the permitted dataset, or a documented deterministic sample for files above 100 MB. Record seed, selection method, row counts and class balance. If distribution is restricted, seek instructor approval for a reproducible download and sampling script. Synthetic UI fixtures alone do not fulfill the dataset requirement.
4. [ ] Document the approved contribution and baseline citation using `paper/draft.md`, `paper/references.bib` and saved reports. Preserve the training-only preprocessing, seed 42 and 20% holdout. Verify both model directories and manifests exist in a fresh clone. Run applicable `tests/test_ml_*.py` checks and distinguish tests requiring full data from those runnable in CI.
5. [ ] Extract PHP checks from `.github/workflows/quality.yml` into `backend-ci.yml`. On push and pull request, filter to PHP backend paths and its workflow. Check out code, configure PHP 8.4 and Composer, install locked dependencies, lint project PHP files with `php -l`, run PHPStan if configured, and run PHPUnit with a JUnit report. Install the matching Python runtime for bridge tests. Archive reports and a sanitized build artifact. Fail on any failed command.
6. [ ] Create `frontend-ci.yml` with frontend-only paths and its workflow. Add a unit test runner, `test` and `typecheck` scripts to `frontend/package.json` and update the lockfile. Test form validation, payload mapping, variant selection and API errors. On Node 22 run `npm ci`, `npm run lint`, `npm run typecheck`, `npm test` and `npm run build` from `frontend/`. Save test and build summaries.
7. [ ] Retain Python checks in a scoped workflow for ML, data tooling and FastAPI changes. Remove duplicate unfiltered tier jobs from `quality.yml` once replacements pass. Shared model, dependency and Compose changes must trigger integration. Avoid requiring a path-skipped workflow on every PR. Use an always-reported integration check for merge protection.
8. [ ] Prove isolation with one PHP-only PR and one frontend-only PR. Introduce a temporary failing assertion on a test branch, capture the failed run and unaffected workflow list, restore the test and capture green runs. The combined check may run independently.

**Evidence** — Repository and branch links, dataset inventory, sample reproduction log, two green workflow screenshots, archived reports and isolation proof.

## Module 2 — Docker and Compose · 20 marks

1. [ ] Keep the existing two-service architecture. Browser → Next.js → `/api/*` rewrite → PHP REST API → `ModelBridge.php` → `backend-php/scripts/ml_worker.py` → saved Python models. Keep FastAPI available for research tests. The brief permits Python alongside PHP.
2. [ ] Standardize service names on `backend` and `frontend`. Change the frontend Docker build to pass `API_INTERNAL_URL=http://backend:8000` before `npm run build`. Next.js generates rewrites at build time. Keep browser requests relative to `/api` and disable static Pages mode for this build. Replace stale `api` and `web` service references in scripts and workflows.
3. [ ] Review `backend-php/Dockerfile` and `frontend/Dockerfile`. Align the Python 3.12 container with the recorded 3.13 model environment or document compatibility through inference tests. Verify Composer autoloading, required PHP extensions, Python dependencies and both model manifests. Replace the PHP development server for public hosting with a production HTTP server such as Apache with PHP and front-controller routing.
4. [ ] Both builds use the repository root as context. Maintain the root `.dockerignore` and, if tailoring per image, use adjacent `Dockerfile.dockerignore` files containing all necessary exclusions. Exclude credentials, .env, local databases, raw data, vendor, node_modules, .next, virtual environments and caches. Confirm required models and reports remain available.
5. [ ] Keep `docker-compose.yml`, explicitly allowed on page 3. Add a named bridge network, health checks, readiness dependencies, restart behavior and a named volume for PHP records. Separate local ports from public exposure. Document image registry, version, build arguments, allowed origins, Python executable, model and storage paths in `.env.example`. Wire each variable into the code or Compose and keep secrets out of browser settings.
6. [ ] Align GHCR image names with Compose. Change `publish-container-images.yml` from `backend/Dockerfile` to `backend-php/Dockerfile`. Produce a commit tag, semantic release tag such as `v1.0.0` and a latest alias after the gate passes. Record immutable digests for deployment.
7. [ ] From a clean checkout create a local .env from the example, supply local values and run the checks below. Repeat after a restart and verify the same synthetic record remains. Keep the volume when shutting down.

```powershell
docker compose config --quiet
docker compose up -d --build
docker compose ps
docker compose exec -T backend sh -c 'cd /app/models/v1 && sha256sum -c checksums.sha256 && cd /app/models/app_input/v1 && sha256sum -c checksums.sha256'
curl.exe -fsS http://localhost:3000/api/health
docker compose restart
```

Wait for healthy services before each request. Verify a known fixture via the UI and check the matching PHP request log. A successful health check alone cannot establish model execution.

**Evidence** — Dockerfiles, ignore rules, redacted configuration, Compose status, network inspection, digest list, model checksum results and restart test.

## Module 3 — Full-stack integration and release gate · 20 marks

1. [ ] Inventory PHP routes in `backend-php/src/App.php` against the Next.js API client. Add missing registration, login, session lookup and logout flows in PHP and the UI. Store password hashes, protect session cookies and state-changing requests, and enforce record ownership. Use disposable accounts in CI. Verify anonymous access and cross-account detail requests are rejected.
2. [ ] Use prediction history as the project's record catalog. Connect list and detail pages to `GET /predictions` and `GET /predictions/{id}`. Confirm a successful submission returns a stable identifier and a saved result. Test invalid IDs, empty history and persistence.
3. [ ] Verify the 14-field form calls `POST /predict` and uses compact artifacts. Test both standard and thin-file modes. Exercise `/score` separately with full-schema fixtures. Compare probabilities to saved reference outputs within a documented tolerance, verify model identity, result display and explanations where supported. Reject missing or invalid features. Keep research-only warnings visible.
4. [ ] Test direct REST requests, allowed and disallowed CORS origins, preflight handling and the same-origin Next.js proxy. Confirm browser requests reach PHP using correlated logs. Verify errors when inference is unavailable and ensure failed submissions do not create successful records.
5. [ ] Create `.github/workflows/integration-e2e.yml` for PRs and release commits. Build both images from the same SHA, launch Compose with a bounded readiness timeout, check manifests and health, run API assertions, then extend `scripts/check_scoring_ui.py` with Playwright for registration → login → submit → result → history → detail → logout. Use a fresh test volume and synthetic inputs. Capture logs, screenshots and test reports even on failure. Clean up the disposable CI stack.
6. [ ] Require the integration check before merge. Tie publishing and deployment to successful tests for the same commit using dependent jobs and reusable workflows. Promote the tested images by digest. Restrict publication and deployment to trusted release events. Remove independent push, tag and manual paths that bypass the gate, including any automatic Pages deployment. Keep PR jobs free of deployment credentials.
7. [ ] Deliberately fail one E2E assertion on a non-production test run. Capture the failed check and skipped release jobs, restore it, then record a successful run. Verify both UI and backend workflows still report independently.

**Evidence** — Third green workflow screenshot and logs, failed-gate proof, synthetic user journey screenshots and PHP-to-model request evidence.

## Module 4 — AWS EC2 deployment · 20 marks

[Verified EC2 deployment and measurements](evidence/module-4/README.md). Optional lifecycle drills and teardown are separate.

1. [ ] Confirm AWS account authorization, budget, region and demonstration period before provisioning. Measure the running stack's memory, disk and CPU needs. Choose a compatible Ubuntu or Amazon Linux instance and record its type, architecture, storage and OS. Set a budget alert and plan cleanup.
2. [x] Provision EC2 with a key pair. Limit SSH 22 to the administrator's trusted source. Expose HTTPS 443 and HTTP 80 only where needed for redirects or certificate setup. Keep application ports 3000 and 8000 private behind a host reverse proxy. Restrict published Docker ports to loopback where appropriate.
3. [x] Install Docker Engine and the Compose plugin. Verify versions and available disk. Configure DNS and TLS, forward traffic to Next.js, set the public origin in PHP and configure persistent storage. Supply production settings outside Git. Use read-only registry credentials if necessary.
4. [x] Deploy the approved Compose configuration and tested release digests. Pull images and run `docker compose up -d --no-build --wait` with the production configuration. Check status, health and logs. Record the release SHA, digests and previous working configuration.
5. [ ] From an external browser test HTTPS, login, prediction, history and logout. Confirm inference via the public proxy and verify private ports are inaccessible externally. Reboot and check recovery. Rehearse rollback using the previous compatible digests and a backed-up data volume.
6. [ ] Measure deployment duration, startup time, request latency and resource use. Record sample count, warm-up, test inputs and method. Preserve actual observations for the manuscript. Keep the demo available for assessment and retire billable resources when authorized.

**Evidence** — Live URL, instance details, redacted inbound rules, Compose status, external browser screenshots, measurement log and rollback record.

## Module 5 — Ansible and journal manuscript · 20 marks

### Container automation

1. [x] Use a Linux control node with authorized Docker access, such as the EC2 host. Record Ansible and `community.docker` versions. Create `ansible/inventory.ini` with an application group targeting every running application container through `community.docker.docker`. Map aliases to actual container names from Compose and refresh after recreations.
2. [x] Write `ansible/install_monitoring.yml` to install and verify a common diagnostic tool such as curl. Account for Debian in the backend and Alpine in the frontend. Check for Python and package-manager privileges. For a minimal image use a guarded raw command if necessary. Perform installation with appropriate privileges while keeping the normal frontend process non-root.
3. [x] Run syntax and inventory checks, then run the playbook twice against the same containers. Verify the tool version on each. A second run must report zero changes, failures and unreachable hosts. Re-run after container recreation because runtime installs are ephemeral.

```bash
ansible-inventory -i ansible/inventory.ini --graph
ansible-playbook -i ansible/inventory.ini ansible/install_monitoring.yml --syntax-check
ansible-playbook -i ansible/inventory.ini ansible/install_monitoring.yml
ansible-playbook -i ansible/inventory.ini ansible/install_monitoring.yml
```

### Research manuscript

4. [x] Use the IEEE journal template for IEEE Transactions on Computational Social Systems. Port `paper/draft.md`, `paper/references.bib` and validated figures into `paper/`. Resolve comments from `final-review.md` and `references-check.md`.
5. [x] Cover the research question, baseline, approved novelty, dataset access, preprocessing, experimental design, results, limitations and ethics. Describe reconstruction limits honestly. Distinguish full and compact holdout metrics, calibration, fairness and low recall. Do not claim an exact baseline replication or real-world lending suitability.
6. [x] Add the required section **System Architecture, DevOps Pipeline & Reproducibility**. Include the architecture diagram, PHP worker, Compose setup, independent checks, combined gate, EC2 measurements, Ansible results, dependency versions, seed, split, hashes and reproduction commands.
7. [x] Compile in Overleaf, resolve references and inspect all figures and tables. Commit the complete buildable source, bibliography, required template assets, figures and `paper/Journal_Manuscript.pdf`. Verify a clean build and link the PDF and journal details in README.

**Evidence** — Inventory, playbook, both execution logs, per-container verification, manuscript source and compiled PDF.

## Final submission audit

- [ ] Update README in the six categories on pages 4–5 of the brief. Include research and dataset, architecture diagram, local and Docker instructions, three workflow screenshots and links, EC2 and Ansible proof, and manuscript citation and link. Make the PHP path the primary capstone demo.
- [ ] Update `docs/Progress.md` with a separate DevOps checklist. Keep the original research completion percentage separate.
- [ ] Prepare the project PDF with repository URL, release SHA, architecture, one section per module, captioned evidence, live URL, limitations and manuscript link. The brief names a project PDF and a manuscript PDF. Prepare both so the assessment evidence is easy to find.
- [ ] From a fresh clone reproduce the documented setup, verify every link with evaluator-level access, inspect PDFs, check redactions and match all screenshots to the release. Verify the public demo again before submission.
- [ ] Submit the GitHub link and project PDF through the course channel once the submission window is confirmed. Keep the manuscript PDF in the repository.
