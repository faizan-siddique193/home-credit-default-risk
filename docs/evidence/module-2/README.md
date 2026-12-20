# Module 2 verification

Local Docker Desktop test on 20 December 2026. The existing home-credit project occupied ports 3000 and 8000, so the verification used a separate project and volume. Use a fresh project name for repeat tests if these ports are already in use.

```powershell
$env:COMPOSE_PROJECT_NAME = 'creditlens-m2'
$env:FRONTEND_PORT = '3100'
$env:BACKEND_PORT = '8100'
$env:CORS_ALLOWED_ORIGINS = 'http://127.0.0.1:3100,http://localhost:3100'
$env:DEMO_URL = 'http://127.0.0.1:3100'
docker compose config --quiet
docker compose up -d --build --wait --wait-timeout 240
docker compose ps
python scripts/check_compose.py
```

The [service status](compose-status.txt) shows both containers healthy on loopback. The [bridge](network.txt) connects both services. [Local image IDs](local-images.txt) identify the tested builds. The v1.0.0 tags are local and no registry publication was performed.

The [proxy health response](proxy-health.json) came from Apache and PHP through Next.js. Both model directories passed [checksum verification](checksums.txt), first full-input and then compact. The Python 3.12 worker used the existing dependency layer. This test used cached layers and did not measure a cold installation.

The synthetic input in [check_compose.py](../../../scripts/check_compose.py) produced probability 0.04930243755607246 both directly and through the proxy. It returned five reasons. The [persistence check](persistence.txt) retrieved the same record after replacing the PHP container. A request from localhost port 3100 received the allowed-origin header. Port 3000 did not.

The Playwright test used the UI's own sample, which differs from the API fixture. It checked invalid input, standard scoring, thin-file scoring, side-by-side comparison and a simulated network failure. [Apache logs](apache-requests.txt) show successful inference requests. [Browser output](browser.txt) recorded 5.5% standard and 7% thin-file.

![Synthetic comparison in the Docker UI](applicant-comparison.png)

To repeat the browser test with Playwright 1.66.0 installed, set CHROME_BIN to your Chrome executable and EVIDENCE_DIR to a new output directory, then run `python scripts/check_scoring_ui.py` with the same DEMO_URL. The [smoke workflow](../../../.github/workflows/compose-smoke.yml) also runs these checks on a disposable stack.

To stop this test project without deleting records, use `docker compose -p creditlens-m2 down`.
