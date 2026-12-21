# Module 1 verification guide

The local baseline is `998f0d2367ed5cb9cbdf2e10d3b3878e5e08a760` on main. Local branches develop and feature/module-1-ci were created from that commit. Use feature branches for scoped work, pull requests into develop for integration, and reviewed merges into main for releases. The existing Compose and Dockerfile edits are separate from this module.

## Checks and results

| Check | Local outcome |
|---|---|
| PHP 8.4 syntax and PHPUnit | Passed, 7 tests and 56 assertions including Python worker inference |
| Frontend on Node 24.11.1 | ESLint, TypeScript and 4 unit tests passed |
| Next.js production bundle | 11 pages generated using the optional worker-thread setting |
| Python 3.13 | 66 tests passed including 56 research and dataset tests, 3 deprecation warnings |
| Artifact integrity | All four pickle hashes matched their manifests |
| GitHub Actions | Both hosted tier checks passed. See isolation results below |
| Dataset | [Preparation and sampling](../../../dataset/README.md) implemented. Raw files and distribution authorization pending |

These results used existing local dependencies. CI installs from the lockfiles on Linux with PHP 8.4, Python 3.13 and Node 22. The Node tests use built-in TypeScript transformation. Use a recent Node 22 release or Node 24.

## Reproduce locally

Run in PowerShell from the root with the Python environment activated and dependencies installed.

```powershell
composer install --working-dir=backend-php
Get-ChildItem backend-php/src,backend-php/public,backend-php/scripts,backend-php/tests -Recurse -Filter *.php | ForEach-Object {
    php -l $_.FullName
    if ($LASTEXITCODE) { throw "Syntax error in $_" }
}
php backend-php/vendor/bin/phpunit -c backend-php/phpunit.xml
python -m pytest tests backend/tests -q
Set-Location frontend
npm.cmd ci
npm.cmd run lint
npm.cmd run typecheck
npm.cmd test
npm.cmd run build
```

If the Next.js CSS loader reports a loopback connection error, set `$env:CREDITLENS_BUILD_THREADS='1'` before rerunning the build. The FastAPI tests need local socket access.

## Hosted push results on 20 December 2026

[GitHub Actions run inventory](runs.json) records all workflows returned for the seven tested commits, including the independent Compose smoke checks. Each row below links to the hosted tier check. A dash means GitHub created no run for that tier.

| Commit | Change | PHP backend CI | Frontend CI |
|---|---|---|---|
| d7e6e67 | Both workflows introduced | [Passed](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50629720071) | [Missing LayoutProps](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50629720107) |
| 226e20c | First frontend probe | — | [Blocked at type checking](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50629784913) |
| db6e40b | Generate Next.js types before tsc | — | [Passed](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50629898920) |
| 0215c78 | PHP assertion added | [Expected failure](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50629784920) | — |
| 256835f | PHP assertion reverted | [Passed](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50630001086) | — |
| 1a74a18 | Type generation fixed on frontend probe branch | — | [Expected failure](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50629899156) |
| 5ad5507 | Frontend assertion reverted | — | [Passed](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50630001596) |

The PHP log showed “Intentional PHP isolation probe” with one failure in eight tests. The frontend log showed “Intentional frontend isolation probe” in the npm test step after type checking succeeded. Each probe changed only files in its own tier. The workflow filters prevented the opposite tier from reporting any result. Both temporary assertions were removed on their respective branches. The feature branch never contained either assertion.

### GitHub screenshots

[PHP success](50629720071.png) · [Frontend success](50629898920.png) · [PHP probe](50629784920.png) · [Frontend probe](50629899156.png)

## Sample reproduction

The [sample](../../../dataset/sample.csv) is a two-column projection of 1,000 stratified observations. The [source notes](../../../dataset/README.md) describe the six counts and the local reproduction command. Both original files passed schema, row-count, uniqueness and disjoint-ID checks. The training file matched the saved split hash.

| Input | Bytes | SHA-256 |
|---|---:|---|
| application_train.csv | 166133370 | 52e96b895b1112e1c853f670e58372719c8441c5ed1c57ac2f7fad559d784f5f |
| application_test.csv | 26567651 | a36161331d839150a67b6216d4de066f543a3b01a34061507d40e76612e0dec8 |

Two extraction runs produced identical six-cell counts. The full 122-column sample stays outside version control. No independent authorization for redistribution of those original records was found.
