# Module 5 verification

[GitHub Actions run 50648758674](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50648758674) used Linux and both published v1.1.0 application containers. See the [control node versions](versions.txt), [running services](services.txt) and [generated inventory](inventory.ini).

| Container | Verified curl | [First run](run-1.txt) changes | [Second run](run-2.txt) changes |
|---|---|---:|---:|
| Debian backend | 7.88.1 | 0 | 0 |
| Alpine frontend | 8.24.0 | 1 | 0 |

Both passes reported zero failures and zero unreachable hosts. The workflow verified the frontend still ran as a non-root user and checked the proxied health endpoint after installation. Terminal output is preserved with trailing whitespace trimmed.

The [manuscript](../../../paper/main.tex) reports these measurements separately from the [local HTTPS rehearsal](../module-4/v1.1.0/https.json). The EC2 deployment and proxy inventory check on the live host remain outstanding. The [README](../../../README.md#module-5---ansible-and-journal-manuscript) includes reproduction commands and the provisional journal target.

## Three-service rehearsal

[Run 50666528743](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50666528743)
also started the deployment Compose override with the two verified v1.1.0 digests
and Caddy. The [generated inventory](proxy/inventory.ini) includes all three.
The [first pass](proxy/run-1.txt) installed curl on the frontend.
The [second pass](proxy/run-2.txt) changed nothing. Container IDs stayed
constant across both runs and a local CA verified the HTTPS health check.
