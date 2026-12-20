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
| GitHub Actions | YAML and path filters checked locally. Hosted runs and screenshots pending |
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

## Hosted evidence checklist

1. Publish the reviewed branch changes when authorized. Verify workflow definitions are present on develop before testing separate PRs.
2. Change only a PHP test on a feature branch. Confirm [PHP CI](../../../.github/workflows/backend-ci.yml) runs and frontend CI has no run for that SHA. Download the PHPUnit report and PHP source archive.
3. Change only a frontend test on another branch. Confirm [frontend CI](../../../.github/workflows/frontend-ci.yml) runs alone among the two tier checks. Save test and build logs.
4. On a disposable branch deliberately fail one assertion and verify the other tier does not report a result. Restore it and capture the successful rerun. A mixed change should trigger both. The Compose smoke workflow is independent and may also run.
5. Record SHA, date, run URL and redacted screenshots here. Avoid requiring a skipped path-specific workflow for every merge. Review the combined gate separately in Module 3.
6. Complete the dataset evidence with authorized files or approved alternative, hashes, sizes and sample counts. Do not substitute model metrics or synthetic fixtures for the dataset.
