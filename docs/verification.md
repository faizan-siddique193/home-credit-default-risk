# CreditLens delivery verification

The [project repository](https://github.com/faizan-siddique193/home-credit-default-risk) contains the PHP API, Python scoring worker, Next.js frontend and model artifacts.

| Check | Evidence |
|---|---|
| Independent PHP and frontend CI, deliberate failures and recovery | [Module 1 runs and screenshots](evidence/module-1/README.md) |
| Compose network, service health, persistent records and model comparison | [Module 2 verification](evidence/module-2/README.md) |
| Account isolation, browser journey and deployment blocking | [Module 3 verification](evidence/module-3/README.md) |
| Hosted container checks | [Compose workflow](https://github.com/faizan-siddique193/home-credit-default-risk/actions/workflows/integration-e2e.yml) |
| Versioned images | [Release workflow](https://github.com/faizan-siddique193/home-credit-default-risk/actions/runs/50634094039) |

The [GitHub Pages demo](https://faizan-siddique193.github.io/home-credit-default-risk/) is a static export. Use the [Compose instructions](../README.md#docker-compose) for live scoring. The previous FastAPI and PostgreSQL screenshots in the compose directory document an earlier architecture.
