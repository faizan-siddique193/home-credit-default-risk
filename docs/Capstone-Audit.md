# CreditLens assessment audit

The assessment brief assigns 20% to each module. This audit distinguishes
tested results from external evidence still needed. See the [project PDF](CreditLens_Project.pdf)
and [journal PDF](../paper/Journal_Manuscript.pdf).

| Module | Verified evidence | Remaining assessment item |
|---|---|---|
| 1 | Independent [PHP and frontend tests](evidence/module-1/README.md), failure isolation and data dictionary | Authorized applicant-level sample or approved alternative |
| 2 | [Compose deployment](evidence/module-4/review/deployment.txt), versioned digests and separate Dockerfiles | None identified |
| 3 | [Gated release](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50755911989), responsive UI and protected history | None identified |
| 4 | [Public scoring](https://52-63-176-69.sslip.io/score), [TLS](evidence/module-4/review/tls.txt) and [inbound rules](evidence/module-4/review/inbound.png) | Demonstrate while AWS coverage remains active |
| 5 | Three-container idempotence, journal source and compiled PDF | Author and venue confirmation, Overleaf verification |

## 1. Source control, research data and independent checks

- The monorepo contains PHP, the Python worker, Next.js, infrastructure and research reports. Main and feature branches are on GitHub. The develop branch exists locally. This review used direct main pushes as requested.
- [PHP](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50755911772) installs Composer dependencies, runs php -l and PHPUnit and archives the application and test results. [Next.js](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50755911895) runs npm ci, lint, type checking, unit tests and a production build. Both use separate path filters. [Deliberate failure tests](evidence/module-1/README.md) confirm isolation in both directions.
- [Research checks](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50755911915) cover the new [class counts](../dataset/target_counts.csv) and synthetic payload. The [dictionary and preparation script](../dataset/README.md) support local reconstruction.
- **Open.** No original applicant files were available here. Aggregate counts and a synthetic request cannot satisfy the requested applicant subset. Obtain the authorized CSVs and confirm distribution rights before publishing a subset, or obtain course acceptance of the documented alternative.

## 2. Docker and Compose

[Compose](../docker-compose.yml) uses a custom bridge, named records volume, health checks, port mappings and [.env settings](../.env.example). Both build contexts have Dockerfile-specific ignore files. The default version now matches the authenticated v1.1.1 release. Existing local .env values take precedence. See [Compose status](evidence/module-2/github/compose-status.txt) for the original release and [the authenticated stack](evidence/module-4/review/deployment.txt) for the current EC2 deployment.

## 3. Integrated workflows and blocking deployment

[Browser and API evidence](evidence/module-3/README.md) covers CORS, authentication, protected lists and details, inference, stored results and logout. [The combined workflow](../.github/workflows/integration-e2e.yml) requires integration before Pages or registry publishing. The negative test skipped Pages and the recovery succeeded. Pages is a static demonstration. Authenticated scoring runs in Compose.

## 4. EC2

[Live deployment evidence](evidence/module-4/README.md) records both v1.1.1 digests on Ubuntu in Sydney, the restricted security group, public TLS, PHP health and authenticated scoring. The current deployment uses an Elastic IP and runs while AWS plan coverage lasts.

## 5. Ansible and manuscript

- [Execution logs](evidence/module-5/README.md) include Debian, Alpine and Caddy on Linux. The second pass required no changes. The script checks that the container IDs stay fixed.
- [The manuscript](../paper/main.tex) includes the required reproducibility section. The [CI build](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50758081429) produced the PDF and [Overleaf import](../paper/overleaf.zip). The ZIP matches the committed TeX, diagram and bibliography.
- **Open.** The draft is anonymous and the IEEE journal target is provisional. Confirm authorship, venue and any required instructor approval of the contribution. The journal includes EC2 observations. Compilation in Overleaf remains pending.

## Rebuild the project report

From the repository root with ReportLab installed, run `python docs/build_project_report.py`. The report uses saved screenshots and terminal output. Select a screenshot in the PDF to open the original on GitHub.
